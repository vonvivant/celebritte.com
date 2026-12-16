#!/usr/bin/env bash
# GitHub-hosted disposable SQL acceptance only. Never connects to a configured remote database.
set -euo pipefail
set +x
cd "$(dirname "$0")/.."
if [[ "${GITHUB_ACTIONS:-}" != true || "${RUNNER_ENVIRONMENT:-}" != github-hosted || "${1:-}" != --disposable-ci || $# -ne 1 ]]; then
  echo 'Refusing: GitHub-hosted disposable CI only' >&2
  exit 2
fi
: "${RUNNER_TEMP:?}"
export PHP_BIN="${PHP_BIN:-php}"
bash scripts/php-strict.sh scripts/check-php.php
root=$(pwd -P)
work=$(mktemp -d "$RUNNER_TEMP/celebritte-sql.XXXXXXXX")
chmod 700 "$work"
work=$(realpath "$work")
case "$work/" in "$root/"*) echo 'Private config inside app root' >&2; exit 2;; esac
hex() { python3 -c "import secrets; print(secrets.token_hex($1))"; }
name=celebritte-sql-$(hex 8)
export MARIADB_ROOT_PASSWORD
MARIADB_ROOT_PASSWORD=$(hex 32)
port=$(python3 -c 'import socket; s=socket.socket(); s.bind(("127.0.0.1",0)); print(s.getsockname()[1]); s.close()')
cleanup() {
  docker rm -f "$name" >/dev/null 2>&1 || true
  rm -f -- "$work"/*.json
  rmdir -- "$work" || true
}
trap cleanup EXIT
# Local loopback only, distinct ephemeral container and port, no host database or data volume.
docker run --rm -d --name "$name" --network host -e MARIADB_ROOT_PASSWORD mariadb:11.4@sha256:221c31c85c2243416cd7067326bc803694243bcf1d1edd3e655bee3e3124a476 \
  --bind-address=127.0.0.1 --port="$port" --skip-name-resolve >/dev/null
docker inspect --format 'MariaDB image ID: {{.Image}}' "$name"
sql() {
  docker exec -i -e MYSQL_PWD="$MARIADB_ROOT_PASSWORD" "$name" mariadb --protocol=socket -uroot --batch --skip-column-names
}
ready=false
for ((i=0;i<60;i++)); do
  # The image entrypoint starts a temporary socket-only server before the final listener.
  # Require loopback TCP readiness as well as root access inside the named container.
  if python3 -c 'import socket,sys; socket.create_connection(("127.0.0.1",int(sys.argv[1])),1).close()' "$port" 2>/dev/null && printf 'SELECT 1;\n' | sql >/dev/null 2>&1; then ready=true; break; fi
  sleep 1
done
if [[ "$ready" != true ]]; then echo 'Disposable MariaDB did not become ready' >&2; exit 1; fi
printf 'SELECT VERSION();\n' | sql
make_config() {
  local path=$1 db=$2 account=$3 password=$4
  # Values are synthetic random hex and fixed loopback; never print the credentials.
  (umask 077; printf '{"host":"127.0.0.1","port":%s,"database":"%s","user":"%s","password":"%s"}\n' "$port" "$db" "$account" "$password" > "$path")
}
# Offline recovery rehearsal: the only source is a schema just populated by this launcher.
# The dump is never logged/uploaded, no --databases (no USE/CREATE DATABASE), no DROP or triggers.
rehearse_restore() (
  set -euo pipefail
  local kind=$1 source=$2 target account secret dir
  [[ "$source" =~ ^celebritte_lab_[0-9a-f]{16}$ ]] || exit 1
  target=celebritte_lab_$(hex 8) || exit 1
  [[ "$target" != "$source" ]] || exit 1
  account=restore_$(hex 6) || exit 1
  secret=$(hex 32) || exit 1
  dir=$(mktemp -d "$work/restore.XXXXXXXX") || exit 1
  chmod 700 "$dir" || exit 1
  umask 077 || exit 1
  trap 'rm -f -- "$dir/source.sql" "$dir/key" "$dir/backup.enc" "$dir/recovered.sql" "$dir/redump.sql" "$dir/db.json" "$dir/catalog.json" "$dir/set/database.enc" "$dir/set/catalog.enc" "$dir/set/manifest.enc" "$dir/set-out/database.bin" "$dir/set-out/catalog.bin" "$dir/set-out/restore-complete.json"; if [[ -d "$dir/set" ]]; then rmdir -- "$dir/set"; fi; if [[ -d "$dir/set-out" ]]; then rmdir -- "$dir/set-out"; fi; rmdir -- "$dir"' EXIT
  dump() {
    docker exec -e MYSQL_PWD="$MARIADB_ROOT_PASSWORD" "$name" mariadb-dump --protocol=socket -uroot \
      --single-transaction --skip-lock-tables --skip-add-locks --skip-add-drop-table --skip-triggers \
      --skip-comments --skip-dump-date --order-by-primary --hex-blob "$1"
  }
  dump "$source" > "$dir/source.sql" || exit 1
  test -s "$dir/source.sql" || exit 1
  bash scripts/php-strict.sh scripts/backup-artifact.php keygen "$dir/key" || exit 1
  bash scripts/php-strict.sh scripts/backup-artifact.php backup-stream "$dir/key" "$dir/source.sql" "$dir/backup.enc" || exit 1
  bash scripts/php-strict.sh scripts/backup-artifact.php verify-stream "$dir/key" "$dir/backup.enc" || exit 1
  bash scripts/php-strict.sh scripts/backup-artifact.php restore-stream "$dir/key" "$dir/backup.enc" "$dir/recovered.sql" || exit 1
  cmp -s "$dir/source.sql" "$dir/recovered.sql" || exit 1
  if [[ "$kind" == publication-admin ]]; then
    # Include the real versioned Studio manifest alongside the SQL artifact. This is not a media-tree snapshot.
    cp -- "$root/studio/server-manifest.json" "$dir/catalog.json" || exit 1
    chmod 600 "$dir/catalog.json" || exit 1
    mkdir -m 700 "$dir/set" "$dir/set-out" || exit 1
    bash scripts/php-strict.sh scripts/backup-artifact.php backup-set "$dir/key" "$dir/set" "database=$dir/source.sql" "catalog=$dir/catalog.json" || exit 1
    bash scripts/php-strict.sh scripts/backup-artifact.php verify-set "$dir/key" "$dir/set" || exit 1
    bash scripts/php-strict.sh scripts/backup-artifact.php restore-set "$dir/key" "$dir/set" "$dir/set-out" || exit 1
    cmp -s "$dir/catalog.json" "$dir/set-out/catalog.bin" || exit 1
    cmp -s "$dir/recovered.sql" "$dir/set-out/database.bin" || exit 1
    echo 'RECOVERY_SET_SQL_CATALOG_OK'
  fi
  printf "CREATE DATABASE \x60%s\x60 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\nCREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\nGRANT ALL PRIVILEGES ON \x60%s\x60.* TO '%s'@'127.0.0.1';\n" "$target" "$account" "$secret" "$target" "$account" | sql >/dev/null 2>&1 || exit 1
  # Restricted to the fresh destination, not root. Suppress SQL/client errors containing fixture data.
  docker exec -i -e MYSQL_PWD="$secret" "$name" mariadb --protocol=tcp -h127.0.0.1 -P"$port" -u"$account" "$target" < "$dir/recovered.sql" >/dev/null 2>&1 || exit 1
  dump "$target" > "$dir/redump.sql" || exit 1
  cmp -s "$dir/source.sql" "$dir/redump.sql" || exit 1
  make_config "$dir/db.json" "$target" "$account" "$secret" || exit 1
  bash scripts/php-strict.sh scripts/restored-db-lab.php --disposable "$dir/db.json" "$root/public" "$kind" || exit 1
  bash scripts/php-strict.sh scripts/restore-quarantine-db-lab.php --disposable "$dir/db.json" "$root/public" || exit 1
  # The source remains untouched by the clone-only access fence.
  dump "$source" > "$dir/redump.sql" || exit 1
  cmp -s "$dir/source.sql" "$dir/redump.sql" || exit 1
  echo "RESTORE_ROUNDTRIP_OK: $kind"
)

failed=()
run_lab() {
  local kind=$1 db fixture secret login login_secret code=0
  db=celebritte_lab_$(hex 8) || return 1
  fixture=fixture_$(hex 6) || return 1
  secret=$(hex 32) || return 1
  # Schema names and SQL credentials are generated by hex(), never from repository inputs.
  if ! printf "CREATE DATABASE \`%s\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\nCREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\nGRANT ALL PRIVILEGES ON \`%s\`.* TO '%s'@'127.0.0.1';\n" "$db" "$fixture" "$secret" "$db" "$fixture" | sql >/dev/null 2>&1; then
    echo "Synthetic schema provisioning failed ($kind)" >&2; return 1
  fi
  make_config "$work/$kind.json" "$db" "$fixture" "$secret" || return 1
  bash scripts/php-strict.sh scripts/mariadb-lab.php prepare --disposable "$work/$kind.json" "$root/public" || return $?
  case "$kind" in
    identity)
      login=login_$(hex 6) || return 1
      login_secret=$(hex 32) || return 1
      if ! printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\nGRANT SELECT ON \`%s\`.users TO '%s'@'127.0.0.1';\nGRANT SELECT, INSERT, UPDATE ON \`%s\`.sessions TO '%s'@'127.0.0.1';\n" "$login" "$login_secret" "$db" "$login" "$db" "$login" | sql >/dev/null 2>&1; then
        echo 'Synthetic least-privilege account provisioning failed' >&2; return 1
      fi
      make_config "$work/login.json" "$db" "$login" "$login_secret" || return 1
      bash scripts/php-strict.sh scripts/mariadb-lab.php exercise --disposable "$work/$kind.json" "$work/login.json" "$root/public" || code=$?
      ;;
    lifecycle)
      bash scripts/php-strict.sh scripts/identity-lifecycle-db-lab.php --disposable "$work/$kind.json" "$root/public" || code=$?
      if (( code == 0 )); then
        login=signup_$(hex 6) || return 1
        login_secret=$(hex 32) || return 1
        local verifier verifier_secret resetter resetter_secret sessioner sessioner_secret
        verifier=verify_$(hex 6) || return 1
        verifier_secret=$(hex 32) || return 1
        resetter=reset_$(hex 6) || return 1
        resetter_secret=$(hex 32) || return 1
        sessioner=identity_$(hex 6) || return 1
        sessioner_secret=$(hex 32) || return 1
        if ! {
          printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
          printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$verifier" "$verifier_secret"
          printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$resetter" "$resetter_secret"
          printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$sessioner" "$sessioner_secret"
          printf "GRANT SELECT (id,email_key,password_hash,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$sessioner"
          printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at), INSERT (token_digest,user_id,created_at,expires_at), UPDATE (revoked_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$sessioner"
          printf "GRANT SELECT (id,state,email_verified_at,password_hash), UPDATE (password_hash) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$resetter"
          printf "GRANT SELECT (token_digest,user_id,purpose,consumed_at,revoked_at,expires_at), INSERT (token_digest,user_id,purpose,created_at,expires_at), UPDATE (consumed_at,revoked_at) ON \x60%s\x60.identity_tokens TO '%s'@'127.0.0.1';\n" "$db" "$resetter"
          printf "GRANT SELECT (user_id,revoked_at), UPDATE (revoked_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$resetter"
          printf "GRANT INSERT (id,email_key,password_hash,locale,created_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT INSERT (id,created_at) ON \x60%s\x60.workspaces TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT INSERT (workspace_id,user_id,role,state,created_at) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT INSERT (user_id,workspace_id,slug,created_at) ON \x60%s\x60.profiles TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (id,state,email_verified_at), UPDATE (email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$verifier"
          printf "GRANT SELECT (token_digest,user_id,purpose,consumed_at,revoked_at,expires_at), INSERT (token_digest,user_id,purpose,created_at,expires_at), UPDATE (consumed_at,revoked_at) ON \x60%s\x60.identity_tokens TO '%s'@'127.0.0.1';\n" "$db" "$verifier"
        } | sql >/dev/null 2>&1; then
          echo 'Synthetic identity role provisioning failed' >&2; return 1
        fi
        make_config "$work/signup.json" "$db" "$login" "$login_secret" || return 1
        make_config "$work/verify.json" "$db" "$verifier" "$verifier_secret" || return 1
        make_config "$work/reset.json" "$db" "$resetter" "$resetter_secret" || return 1
        make_config "$work/identity-login.json" "$db" "$sessioner" "$sessioner_secret" || return 1
        bash scripts/php-strict.sh scripts/identity-restricted-db-lab.php --disposable "$work/$kind.json" "$work/signup.json" "$work/verify.json" "$work/reset.json" "$work/identity-login.json" "$root/public" || code=$?
      fi
      if (( code == 0 )); then
        bash scripts/php-strict.sh scripts/identity-mail-db-lab.php prepare --disposable "$work/$kind.json" "$root/public" || code=$?
      fi
      if (( code == 0 )); then
        local mail_role
        for mail_role in identity_mail_signup identity_mail_request identity_mail_worker identity_mail_activate; do
          login=idmail_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            case "$mail_role" in
              identity_mail_signup)
                printf "GRANT INSERT (id,email_key,locale,created_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (id,created_at) ON \x60%s\x60.workspaces TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (workspace_id,user_id,role,created_at) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (user_id,workspace_id,slug,created_at) ON \x60%s\x60.profiles TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (token_digest,user_id,purpose,created_at,expires_at) ON \x60%s\x60.identity_tokens TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (token_digest,email_digest,locale,envelope,available_at,created_at) ON \x60%s\x60.identity_mail_outbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              identity_mail_activate)
                printf "GRANT SELECT (id,email_key,state,email_verified_at), UPDATE (password_hash,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,purpose,consumed_at,revoked_at,expires_at), UPDATE (consumed_at,revoked_at) ON \x60%s\x60.identity_tokens TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,email_digest) ON \x60%s\x60.identity_mail_outbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              identity_mail_request)
                printf "GRANT SELECT (id,email_key,state,email_verified_at,password_hash,locale) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,purpose,consumed_at,revoked_at,created_at), INSERT (token_digest,user_id,purpose,created_at,expires_at), UPDATE (revoked_at) ON \x60%s\x60.identity_tokens TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (token_digest,email_digest,locale,envelope,available_at,created_at) ON \x60%s\x60.identity_mail_outbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              identity_mail_worker)
                printf "GRANT SELECT (id,email_key,state,email_verified_at,password_hash) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,purpose,consumed_at,revoked_at,expires_at) ON \x60%s\x60.identity_tokens TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,email_digest,locale,envelope,state,attempts,available_at,lease_until), UPDATE (state,attempts,available_at,lease_until,envelope) ON \x60%s\x60.identity_mail_outbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              *) return 1;;
            esac
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic identity mail role provisioning failed' >&2; return 1
          fi
          make_config "$work/$mail_role.json" "$db" "$login" "$login_secret" || return 1
        done
        bash scripts/php-strict.sh scripts/identity-mail-db-lab.php exercise --disposable "$work/$kind.json" "$root/public" "$work" || code=$?
      fi
      ;;
    organizer)
      bash scripts/php-strict.sh scripts/organizer-db-lab.php --disposable "$work/$kind.json" "$root/public" || code=$?
      if (( code == 0 )); then
        login=mail_$(hex 6) || return 1
        login_secret=$(hex 32) || return 1
        if ! {
          printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
          printf "GRANT SELECT (dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,state,attempts,lease_generation,lease_until,available_at,created_at), UPDATE (state,attempts,lease_generation,lease_until,available_at) ON \x60%s\x60.organizer_outbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (id,workspace_id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (id,email_key,email_verified_at,state) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version) ON \x60%s\x60.organizer_notification_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (email_digest,reason,blocked,version,changed_at) ON \x60%s\x60.organizer_mail_suppression TO '%s'@'127.0.0.1';\n" "$db" "$login"
        } | sql >/dev/null 2>&1; then
          echo 'Synthetic mail account provisioning failed' >&2; return 1
        fi
        make_config "$work/mail.json" "$db" "$login" "$login_secret" || return 1
        local links_login links_secret
        links_login=links_$(hex 6) || return 1
        links_secret=$(hex 32) || return 1
        if ! {
          printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$links_login" "$links_secret"
          printf "GRANT SELECT (dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,state,attempts,lease_generation,lease_until,available_at,created_at), UPDATE (state,attempts,lease_generation,lease_until,available_at) ON \x60%s\x60.organizer_outbox TO '%s'@'127.0.0.1';\n" "$db" "$links_login"
          printf "GRANT SELECT (id,workspace_id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$links_login"
          printf "GRANT SELECT (id,email_key,email_verified_at,state) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$links_login"
          printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$links_login"
          printf "GRANT SELECT (workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version) ON \x60%s\x60.organizer_notification_consent TO '%s'@'127.0.0.1';\n" "$db" "$links_login"
          printf "GRANT SELECT (email_digest,reason,blocked,version,changed_at) ON \x60%s\x60.organizer_mail_suppression TO '%s'@'127.0.0.1';\n" "$db" "$links_login"
        } | sql >/dev/null 2>&1; then
          echo 'Synthetic mail account provisioning failed' >&2; return 1
        fi
        make_config "$work/mail-links.json" "$db" "$links_login" "$links_secret" || return 1
        if ! printf "GRANT SELECT (token_digest,email_digest,issued_at,expires_at), INSERT (token_digest,email_digest,issued_at,expires_at) ON \x60%s\x60.organizer_mail_unsubscribe_tokens TO '%s'@'127.0.0.1';\n" "$db" "$links_login" | sql >/dev/null 2>&1; then
          echo 'Synthetic unsubscribe issuance grant failed' >&2; return 1
        fi
        bash scripts/php-strict.sh scripts/organizer-worker-db-lab.php --disposable "$work/$kind.json" "$work/mail.json" "$work/mail-links.json" "$root/public" || code=$?
      fi
      if (( code == 0 )); then
        local org_role
        for org_role in reader rsvp content events; do
          login=organizer_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            case "$org_role" in
              reader)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,title) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at,email_key) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,guest_target,share_wishes,version) ON \x60%s\x60.organizer_settings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,capacity,confirmed,status,version) ON \x60%s\x60.organizer_invitations TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,title,starts_at,ends_at,visibility,version) ON \x60%s\x60.organizer_schedule TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,title,description,quantity,priority,status,visibility,link,version) ON \x60%s\x60.organizer_wishlist TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,kind,body,moderation,is_read,archived,created_at,version) ON \x60%s\x60.organizer_inbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,version) ON \x60%s\x60.organizer_notification_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,currency,fund_target,fund_declared,card_unit,card_quantity,card_declared,card_basis) ON \x60%s\x60.organizer_money_goal_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (email_digest,blocked) ON \x60%s\x60.organizer_mail_suppression TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              rsvp)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at,locale) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,capacity,confirmed,status,version), UPDATE (confirmed,status,version) ON \x60%s\x60.organizer_invitations TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,state,available_at,created_at) ON \x60%s\x60.organizer_outbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              content)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at,email_key) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version), INSERT (workspace_id,event_id,guest_target,share_wishes,version), UPDATE (guest_target,share_wishes,version) ON \x60%s\x60.organizer_settings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT DELETE, SELECT (workspace_id,event_id,id,version,capacity,confirmed,status), INSERT (workspace_id,event_id,id,capacity,version), UPDATE (capacity,version) ON \x60%s\x60.organizer_invitations TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT DELETE, SELECT (workspace_id,event_id,id,version), INSERT (workspace_id,event_id,id,title,starts_at,ends_at,visibility,version), UPDATE (title,starts_at,ends_at,visibility,version) ON \x60%s\x60.organizer_schedule TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT DELETE, SELECT (workspace_id,event_id,id,version), INSERT (workspace_id,event_id,id,title,description,quantity,priority,status,visibility,link,version), UPDATE (title,description,quantity,priority,status,visibility,link,version) ON \x60%s\x60.organizer_wishlist TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,version), UPDATE (moderation,is_read,archived,version) ON \x60%s\x60.organizer_inbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version), INSERT (workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version), UPDATE (recipient_id,email_digest,verified_at,enabled,enabled_at,version) ON \x60%s\x60.organizer_notification_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,currency), INSERT (workspace_id,event_id,version,actor_id,currency,fund_target,fund_declared,card_unit,card_quantity,card_declared,card_basis,created_at) ON \x60%s\x60.organizer_money_goal_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              events)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,slug,title,visibility,policy_version,created_at,index_opt_in), INSERT (id,workspace_id,owner_user_id,slug,title,lifecycle,visibility,index_opt_in,policy_version,created_at), UPDATE (slug,title,lifecycle,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id) ON \x60%s\x60.workspaces TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              *) return 1;;
            esac
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic organizer role provisioning failed' >&2; return 1
          fi
          make_config "$work/organizer-$org_role.json" "$db" "$login" "$login_secret" || return 1
        done
        bash scripts/php-strict.sh scripts/organizer-restricted-db-lab.php --disposable "$work/$kind.json" "$work/organizer-reader.json" "$work/organizer-rsvp.json" "$work/organizer-content.json" "$work/organizer-events.json" "$root/public" || code=$?
      fi
      ;;
    publication-admin)
      (umask 077; python3 scripts/studio-manifest.py --projects > "$work/projects.json") || return $?
      bash scripts/php-strict.sh scripts/publication-admin-db-lab.php --disposable "$work/$kind.json" "$root/public" < "$work/projects.json" || code=$?
      rm -f -- "$work/projects.json"
      if (( code == 0 )); then
        login=reader_$(hex 6) || return 1
        login_secret=$(hex 32) || return 1
        if ! {
          printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
          printf "GRANT SELECT (user_id,workspace_id,slug) ON \`%s\`.profiles TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (id,state,email_verified_at,locale) ON \`%s\`.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (workspace_id,id,owner_user_id,slug,lifecycle,visibility,index_opt_in,policy_version) ON \`%s\`.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (workspace_id,user_id,role,state) ON \`%s\`.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \`%s\`.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (workspace_id,event_id,id,schema_version,payload_json,payload_hash) ON \`%s\`.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (workspace_id,event_id,order_id,expires_at,revoked_at,granted_at) ON \`%s\`.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \`%s\`.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \`%s\`.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
          printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \`%s\`.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
        } | sql >/dev/null 2>&1; then
          echo 'Synthetic publication reader provisioning failed' >&2; return 1
        fi
        make_config "$work/publication-reader.json" "$db" "$login" "$login_secret" || return 1
        bash scripts/php-strict.sh scripts/publication-reader-db-lab.php --disposable "$work/$kind.json" "$work/publication-reader.json" "$root/public" || code=$?
      fi
      if (( code == 0 )); then
        local admin_role
        for admin_role in admin_elevation admin_prices admin_offers admin_moderation; do
          login=admin_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            case "$admin_role" in
              admin_elevation)
                printf "GRANT SELECT (id,state,email_verified_at,password_hash) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,role,enabled,generation,seed_envelope,last_counter), UPDATE (last_counter) ON \x60%s\x60.admin_principals TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,token_digest,base_digest,revoked_at), INSERT (token_digest,user_id,base_digest,generation,issued_at,expires_at,mfa_at), UPDATE (revoked_at) ON \x60%s\x60.admin_sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (id,actor_id,operation,subject_id,reason,detail_json,created_at) ON \x60%s\x60.admin_audit TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              admin_prices)
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,role,enabled,generation) ON \x60%s\x60.admin_principals TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,base_digest,generation,issued_at,expires_at,mfa_at,revoked_at) ON \x60%s\x60.admin_sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (id,actor_id,operation,subject_id,reason,detail_json,created_at) ON \x60%s\x60.admin_audit TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id) ON \x60%s\x60.admin_catalog_mutex TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until,enabled,free_allowed,admin_version), INSERT (id,plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until,enabled,free_allowed), UPDATE (enabled,admin_version) ON \x60%s\x60.billing_price_versions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (price_version_id,code,unit_minor,max_quantity), INSERT (price_version_id,code,unit_minor,max_quantity) ON \x60%s\x60.billing_price_addons TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              admin_offers)
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,role,enabled,generation) ON \x60%s\x60.admin_principals TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,base_digest,generation,issued_at,expires_at,mfa_at,revoked_at) ON \x60%s\x60.admin_sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (id,actor_id,operation,subject_id,reason,detail_json,created_at) ON \x60%s\x60.admin_audit TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id) ON \x60%s\x60.admin_catalog_mutex TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,market,currency,valid_from,valid_until,free_allowed) ON \x60%s\x60.billing_price_versions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (price_version_id,id,kind,discount_value,expires_at,max_uses,used_slots,enabled,admin_version), INSERT (price_version_id,id,kind,discount_value,expires_at,max_uses), UPDATE (enabled,admin_version) ON \x60%s\x60.billing_coupons TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,price_version_id,valid_from,valid_until,max_grants,max_per_workspace,used_slots,enabled,admin_version), INSERT (id,price_version_id,valid_from,valid_until,max_grants,max_per_workspace), UPDATE (enabled,admin_version) ON \x60%s\x60.billing_free_policies TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,enabled,admin_version), UPDATE (enabled,admin_version) ON \x60%s\x60.billing_free_switch TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              admin_moderation)
                printf "GRANT SELECT (id,state,email_verified_at,locale,created_at), UPDATE (state) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at), UPDATE (revoked_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,role,enabled,generation) ON \x60%s\x60.admin_principals TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,base_digest,generation,issued_at,expires_at,mfa_at,revoked_at) ON \x60%s\x60.admin_sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,actor_id,operation,subject_id,created_at), INSERT (id,actor_id,operation,subject_id,reason,detail_json,created_at) ON \x60%s\x60.admin_audit TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,consumed_at,revoked_at), UPDATE (revoked_at) ON \x60%s\x60.identity_tokens TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,version), INSERT (user_id,version), UPDATE (version) ON \x60%s\x60.admin_user_versions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,owner_user_id,lifecycle,visibility,policy_version,created_at), UPDATE (lifecycle,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT DELETE, SELECT (workspace_id,event_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revoked_at), UPDATE (revoked_at) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at), UPDATE (revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,currency,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id,policy_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              *) return 1;;
            esac
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic admin role provisioning failed' >&2; return 1
          fi
          make_config "$work/$admin_role.json" "$db" "$login" "$login_secret" || return 1
        done
        bash scripts/php-strict.sh scripts/admin-restricted-db-lab.php --disposable "$work/$kind.json" "$work/admin_elevation.json" "$work/admin_prices.json" "$work/admin_offers.json" "$work/admin_moderation.json" "$root/public" || code=$?
      fi
      if (( code == 0 )); then
        local owner_role
        for owner_role in owner_drafts owner_publication owner_guest_grants; do
          login=owner_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            case "$owner_role" in
              owner_drafts)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,payload_json,payload_hash,created_at), INSERT (id,workspace_id,event_id,author_user_id,schema_version,payload_json,payload_hash,created_at) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id,version), INSERT (workspace_id,event_id,revision_id,version,updated_at), UPDATE (revision_id,version,updated_at) ON \x60%s\x60.event_drafts TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              owner_publication)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version), UPDATE (lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id,version) ON \x60%s\x60.event_drafts TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,payload_json,payload_hash) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT DELETE, SELECT (workspace_id,event_id,revision_id), INSERT (workspace_id,event_id,revision_id,published_at), UPDATE (revision_id,published_at) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              owner_guest_grants)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.organizer_invitations TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,invitation_id,scope,policy_version,issued_at,expires_at,redeemed_at,session_expires_at,revoked_at), INSERT (workspace_id,event_id,id,invitation_id,scope,policy_version,token_digest,issued_at,expires_at), UPDATE (revoked_at) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              *) return 1;;
            esac
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic owner role provisioning failed' >&2; return 1
          fi
          make_config "$work/$owner_role.json" "$db" "$login" "$login_secret" || return 1
        done
        bash scripts/php-strict.sh scripts/owner-restricted-db-lab.php --disposable "$work/$kind.json" "$work/owner_guest_grants.json" "$work/owner_drafts.json" "$work/owner_publication.json" "$root/public" || code=$?
      fi
      ;;
    admin-oidc)
      bash scripts/php-strict.sh scripts/admin-oidc-db-lab.php --disposable "$work/$kind.json" "$root/public" || code=$?
      if (( code == 0 )); then
        local oidc_role
        for oidc_role in oidc_attempts oidc_link_proof oidc_accounts oidc_unlink; do
          login=oidc_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            case "$oidc_role" in
              oidc_unlink)
                printf "GRANT SELECT (id,password_hash,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,token_digest,revoked_at,expires_at,created_at), UPDATE (revoked_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id) ON \x60%s\x60.admin_principals TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT DELETE, SELECT (user_id,issuer) ON \x60%s\x60.identities TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              oidc_attempts)
                printf "GRANT DELETE, SELECT (state_digest,browser_digest,provider,client_scope,secret_envelope,mode,slug,locale,base_digest,expires_at), INSERT (state_digest,browser_digest,provider,client_scope,secret_envelope,mode,slug,locale,base_digest,created_at,expires_at) ON \x60%s\x60.oidc_attempts TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              oidc_link_proof)
                printf "GRANT SELECT (id,password_hash,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,token_digest,revoked_at,expires_at,created_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id) ON \x60%s\x60.admin_principals TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              oidc_accounts)
                printf "GRANT SELECT (id,email_key,state,email_verified_at), INSERT (id,email_key,email_verified_at,locale,created_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,token_digest,revoked_at,expires_at,created_at), INSERT (token_digest,user_id,created_at,expires_at), UPDATE (revoked_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id) ON \x60%s\x60.admin_principals TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,issuer,subject), INSERT (user_id,issuer,subject,created_at) ON \x60%s\x60.identities TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (id,created_at) ON \x60%s\x60.workspaces TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (workspace_id,user_id,role,created_at) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (user_id,slug), INSERT (user_id,workspace_id,slug,created_at) ON \x60%s\x60.profiles TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              *) return 1;;
            esac
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic OIDC role provisioning failed' >&2; return 1
          fi
          make_config "$work/$oidc_role.json" "$db" "$login" "$login_secret" || return 1
        done
        bash scripts/php-strict.sh scripts/oidc-restricted-db-lab.php --disposable "$work/$kind.json" "$work/oidc_attempts.json" "$work/oidc_accounts.json" "$work/oidc_link_proof.json" "$work/oidc_unlink.json" "$root/public" || code=$?
      fi
      ;;
    guest)
      bash scripts/php-strict.sh scripts/guest-db-lab.php --disposable "$work/$kind.json" "$root/public" || code=$?
      if (( code == 0 )); then
        local guest_role
        for guest_role in guest_session guest_reader guest_rsvp guest_inbox guest_details; do
          login=guest_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            case "$guest_role" in
              guest_session)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,scope,policy_version,expires_at,session_expires_at,session_digest,redeemed_at,revoked_at,id,token_digest), UPDATE (redeemed_at,session_digest,session_expires_at,revoked_at) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              guest_reader)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,schema_version,payload_json,payload_hash) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,scope,policy_version,expires_at,session_expires_at,session_digest,redeemed_at,revoked_at) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              guest_rsvp)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at,locale) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,scope,policy_version,expires_at,session_expires_at,session_digest,redeemed_at,revoked_at,invitation_id) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,capacity,confirmed,status,version), UPDATE (status,confirmed,version) ON \x60%s\x60.organizer_invitations TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,state,available_at,created_at) ON \x60%s\x60.organizer_outbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              guest_inbox)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at,locale) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,scope,policy_version,expires_at,session_expires_at,session_digest,redeemed_at,revoked_at,id) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,share_wishes) ON \x60%s\x60.organizer_settings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,kind,body,moderation,archived,created_at), INSERT (workspace_id,event_id,id,kind,body,moderation,is_read,archived,created_at,version) ON \x60%s\x60.organizer_inbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,grant_id,request_id,payload_hash), INSERT (workspace_id,event_id,grant_id,request_id,message_id,payload_hash) ON \x60%s\x60.guest_inbox_receipts TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,state,available_at,created_at) ON \x60%s\x60.organizer_outbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              guest_details)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,scope,policy_version,expires_at,session_expires_at,session_digest,redeemed_at,revoked_at) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,title,starts_at,ends_at,visibility) ON \x60%s\x60.organizer_schedule TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,title,description,quantity,priority,status,visibility,link) ON \x60%s\x60.organizer_wishlist TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              *) return 1;;
            esac
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic guest role provisioning failed' >&2; return 1
          fi
          make_config "$work/$guest_role.json" "$db" "$login" "$login_secret" || return 1
        done
        (umask 077; python3 scripts/studio-manifest.py --projects > "$work/guest-projects.json") || return $?
        bash scripts/php-strict.sh scripts/guest-restricted-db-lab.php --disposable "$work/$kind.json" "$work/guest_session.json" "$work/guest_reader.json" "$work/guest_rsvp.json" "$work/guest_inbox.json" "$work/guest_details.json" "$root/public" < "$work/guest-projects.json" || code=$?
        rm -f -- "$work/guest-projects.json"
      fi
      if (( code == 0 )); then
        local optional_role
        for optional_role in public_timing guest_reader_timing owner_timing guest_mail_consent invitation_consent_reader invitation_suppression owner_invitation_mail owner_guest_grants owner_drafts owner_publication; do
          login=optional_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            case "$optional_role" in
              public_timing)
                printf "GRANT SELECT (user_id,workspace_id,slug) ON \x60%s\x60.profiles TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at,locale) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,id,owner_user_id,slug,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,schema_version,payload_json,payload_hash) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,expires_at,revoked_at,granted_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,policy_version,revision_id,timing_version,changed_at) ON \x60%s\x60.event_published_timing TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,starts_at,ends_at,time_zone) ON \x60%s\x60.organizer_event_timing_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              guest_reader_timing)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,schema_version,payload_json,payload_hash) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,scope,policy_version,expires_at,session_expires_at,session_digest,redeemed_at,revoked_at) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,policy_version,revision_id,timing_version,changed_at) ON \x60%s\x60.event_published_timing TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,starts_at,ends_at,time_zone) ON \x60%s\x60.organizer_event_timing_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              owner_timing)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,policy_version,revision_id,timing_version,changed_at), INSERT (workspace_id,event_id,version,policy_version,revision_id,timing_version,changed_at), UPDATE (version,policy_version,revision_id,timing_version,changed_at) ON \x60%s\x60.event_published_timing TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,starts_at,ends_at,time_zone) ON \x60%s\x60.organizer_event_timing_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              guest_mail_consent)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at,email_key) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,token_digest,scope,policy_version,expires_at,redeemed_at,revoked_at) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,recipient_id,version,enabled,email_digest,verified_at,policy_version,expires_at,changed_at), INSERT (workspace_id,event_id,recipient_id,version,enabled,email_digest,verified_at,policy_version,expires_at,changed_at), UPDATE (version,enabled,email_digest,verified_at,policy_version,expires_at,changed_at) ON \x60%s\x60.guest_invitation_recipient_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              invitation_consent_reader)
                printf "GRANT SELECT (id,state,email_verified_at,email_key) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,id,lifecycle,visibility,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,recipient_id,enabled,email_digest,verified_at,policy_version,expires_at) ON \x60%s\x60.guest_invitation_recipient_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              invitation_suppression)
                printf "GRANT SELECT (email_digest,reason,blocked,version) ON \x60%s\x60.organizer_mail_suppression TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              owner_invitation_mail)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,token_digest,scope,policy_version,expires_at,redeemed_at,revoked_at) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,grant_id,claim_id,reserved_at,status,finished_at), INSERT (workspace_id,event_id,grant_id,claim_id,reserved_at,status), UPDATE (status,finished_at) ON \x60%s\x60.guest_invitation_mail_attempts TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              owner_guest_grants)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.organizer_invitations TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,invitation_id,scope,policy_version,issued_at,expires_at,redeemed_at,session_expires_at,revoked_at), INSERT (workspace_id,event_id,id,invitation_id,scope,policy_version,token_digest,issued_at,expires_at), UPDATE (revoked_at) ON \x60%s\x60.event_guest_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              owner_drafts)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,payload_json,payload_hash,created_at), INSERT (id,workspace_id,event_id,author_user_id,schema_version,payload_json,payload_hash,created_at) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id,version), INSERT (workspace_id,event_id,revision_id,version,updated_at), UPDATE (revision_id,version,updated_at) ON \x60%s\x60.event_drafts TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              owner_publication)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version), UPDATE (lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,revision_id,version) ON \x60%s\x60.event_drafts TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,payload_json,payload_hash) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT DELETE, SELECT (workspace_id,event_id,revision_id), INSERT (workspace_id,event_id,revision_id,published_at), UPDATE (revision_id,published_at) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              *) return 1;;
            esac
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic optional publication role provisioning failed' >&2; return 1
          fi
          make_config "$work/optional-$optional_role.json" "$db" "$login" "$login_secret" || return 1
        done
        bash scripts/php-strict.sh scripts/publication-optional-restricted-db-lab.php --disposable "$work/$kind.json" "$root/public" "$work" || code=$?
      fi
      ;;
    billing)
      bash scripts/php-strict.sh scripts/billing-db-lab.php --disposable "$work/$kind.json" "$root/public" || code=$?
      if (( code == 0 )); then
        local hook_user hook_secret
        hook_user=hook_$(hex 6) || return 1
        hook_secret=$(hex 32) || return 1
        if ! {
          printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$hook_user" "$hook_secret"
          printf "GRANT SELECT (merchant,environment,receipt_key,payment_id), INSERT (merchant,environment,receipt_key,payment_id,received_at,available_at) ON \x60%s\x60.billing_provider_inbox TO '%s'@'127.0.0.1';\n" "$db" "$hook_user"
        } | sql >/dev/null 2>&1; then
          echo 'Synthetic mp_webhook grants failed' >&2; return 1
        fi
        make_config "$work/hook.json" "$db" "$hook_user" "$hook_secret" || return 1
        local reconcile_user reconcile_secret
        reconcile_user=reconcile_$(hex 6) || return 1
        reconcile_secret=$(hex 32) || return 1
        if ! {
          printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$reconcile_user" "$reconcile_secret"
          printf "GRANT SELECT (merchant,environment,receipt_key,payment_id,state,attempts,available_at,lease_until,outcome), UPDATE (state,attempts,available_at,lease_until,outcome) ON \x60%s\x60.billing_provider_inbox TO '%s'@'127.0.0.1';\n" "$db" "$reconcile_user"
          printf "GRANT SELECT (workspace_id,id,lifecycle,index_opt_in,policy_version), UPDATE (lifecycle,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$reconcile_user"
          printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,currency,state,price_version_id,coupon_id,total_minor,quote_json,quote_hash,created_at,quote_expires_at), UPDATE (state) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$reconcile_user"
          printf "GRANT SELECT (order_id,merchant,environment,payment_id,observed_at,observed_status,refunded_minor), INSERT (order_id,merchant,environment,payment_id,observed_at,observed_status,refunded_minor), UPDATE (observed_at,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$reconcile_user"
          printf "GRANT SELECT (order_id,observation_hash,payment_id,observed_at,decision), INSERT (order_id,observation_hash,payment_id,observed_at,observed_status,total_minor,refunded_minor,decision,received_at) ON \x60%s\x60.billing_payment_ledger TO '%s'@'127.0.0.1';\n" "$db" "$reconcile_user"
          printf "GRANT SELECT (order_id,workspace_id,event_id,granted_at,expires_at,revoked_at), INSERT (order_id,workspace_id,event_id,granted_at,expires_at,revoked_at), UPDATE (revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$reconcile_user"
        } | sql >/dev/null 2>&1; then
          echo 'Synthetic mp_reconcile grants failed' >&2; return 1
        fi
        make_config "$work/reconcile.json" "$db" "$reconcile_user" "$reconcile_secret" || return 1
        bash scripts/php-strict.sh scripts/billing-worker-db-lab.php --disposable "$work/$kind.json" "$work/hook.json" "$work/reconcile.json" "$root/public" || code=$?
      fi
      if (( code == 0 )); then
        local billing_role
        for billing_role in billing_owner_read billing_checkout billing_free_grant billing_dispatch billing_preference; do
          login=billing_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            case "$billing_role" in
              billing_owner_read)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until,enabled) ON \x60%s\x60.billing_price_versions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (price_version_id,code,unit_minor,max_quantity) ON \x60%s\x60.billing_price_addons TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,owner_user_id,merchant,environment,currency,state,total_minor,quote_expires_at,created_at) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              billing_checkout)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until,enabled,free_allowed) ON \x60%s\x60.billing_price_versions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (price_version_id,code,unit_minor,max_quantity) ON \x60%s\x60.billing_price_addons TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (price_version_id,id,kind,discount_value,expires_at,max_uses,used_slots,enabled), UPDATE (used_slots) ON \x60%s\x60.billing_coupons TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,owner_user_id,request_key,request_hash,quote_json,quote_hash,state,price_version_id,coupon_id,merchant,environment,currency), INSERT (id,workspace_id,event_id,owner_user_id,request_key,request_hash,price_version_id,coupon_id,merchant,environment,currency,total_minor,quote_json,quote_hash,state,created_at,quote_expires_at), UPDATE (state) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,enabled) ON \x60%s\x60.billing_free_switch TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,price_version_id,enabled,valid_from,valid_until,max_grants,max_per_workspace,used_slots) ON \x60%s\x60.billing_free_policies TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,policy_id,workspace_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              billing_free_grant)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,owner_user_id,merchant,environment,currency,state,total_minor,quote_expires_at,price_version_id,coupon_id,quote_json,quote_hash,created_at), UPDATE (state) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,market,currency,enabled,free_allowed) ON \x60%s\x60.billing_price_versions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,enabled) ON \x60%s\x60.billing_free_switch TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,price_version_id,enabled,valid_from,valid_until,max_grants,max_per_workspace,used_slots), UPDATE (used_slots) ON \x60%s\x60.billing_free_policies TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,policy_id,workspace_id,event_id), INSERT (order_id,policy_id,workspace_id,event_id,owner_user_id,granted_at) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,workspace_id,event_id), INSERT (order_id,workspace_id,event_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              billing_dispatch)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,owner_user_id,merchant,environment,currency,state,total_minor,quote_expires_at,price_version_id,coupon_id,quote_json,quote_hash,created_at), UPDATE (state) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              billing_preference)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,workspace_id,event_id,owner_user_id,merchant,environment,currency,state,total_minor,quote_expires_at) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (order_id,merchant,environment,preference_id,checkout_url), INSERT (order_id,merchant,environment,preference_id,checkout_url,recorded_at) ON \x60%s\x60.billing_provider_preferences TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              *) return 1;;
            esac
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic owner billing role provisioning failed' >&2; return 1
          fi
          make_config "$work/$billing_role.json" "$db" "$login" "$login_secret" || return 1
        done
        bash scripts/php-strict.sh scripts/billing-owner-restricted-db-lab.php --disposable "$work/$kind.json" "$root/public" "$work" || code=$?
      fi
      ;;
    remember)
      bash scripts/php-strict.sh scripts/remember-db-lab.php --disposable "$work/$kind.json" "$root/public" || code=$?
      if (( code == 0 )); then
        local mode
        for mode in activities timing; do
          login=remember_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            printf "GRANT SELECT (id,workspace_id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
            printf "GRANT SELECT (id,email_key,email_verified_at,state) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
            printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
            printf "GRANT SELECT (workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version) ON \x60%s\x60.organizer_remember_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
            printf "GRANT SELECT (workspace_id,event_id,rule_id,version,rule_json,created_at) ON \x60%s\x60.organizer_remember_rule_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
            printf "GRANT SELECT (workspace_id,event_id,rule_id,ordinal,occurrence_id,rule_version,recipient_id,consent_version,planned_at,anchor_at,created_at), INSERT (workspace_id,event_id,rule_id,ordinal,occurrence_id,rule_version,recipient_id,consent_version,planned_at,anchor_at,created_at) ON \x60%s\x60.organizer_remember_occurrences TO '%s'@'127.0.0.1';\n" "$db" "$login"
            printf "GRANT SELECT (workspace_id,event_id,id,starts_at) ON \x60%s\x60.organizer_schedule TO '%s'@'127.0.0.1';\n" "$db" "$login"
            if [[ "$mode" == timing ]]; then
              printf "GRANT SELECT (workspace_id,event_id,version,starts_at,time_zone) ON \x60%s\x60.organizer_event_timing_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
            fi
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic Remember materializer grants failed' >&2; return 1
          fi
          make_config "$work/remember-$mode.json" "$db" "$login" "$login_secret" || return 1
        done
        bash scripts/php-strict.sh scripts/remember-restricted-db-lab.php --disposable "$work/$kind.json" "$work/remember-activities.json" "$work/remember-timing.json" "$root/public" || code=$?
      fi
      if (( code == 0 )); then
        for mode in delivery delivery-timing-links scan; do
          login=remember_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            if [[ "$mode" == scan ]]; then
              printf "GRANT SELECT (merchant,environment,last_workspace_id,last_event_id,version), INSERT (merchant,environment,last_workspace_id,last_event_id,version,updated_at), UPDATE (last_workspace_id,last_event_id,version,updated_at) ON \x60%s\x60.organizer_remember_scan TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,event_id,enabled) ON \x60%s\x60.organizer_remember_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,event_id,occurrence_id) ON \x60%s\x60.organizer_remember_occurrences TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (occurrence_id,merchant,environment,state) ON \x60%s\x60.organizer_remember_delivery TO '%s'@'127.0.0.1';\n" "$db" "$login"
            else
              printf "GRANT SELECT (occurrence_id,dedupe_key,merchant,environment,locale,state,attempts,lease_generation,available_at,lease_until,created_at), INSERT (occurrence_id,dedupe_key,merchant,environment,locale,state,available_at,created_at), UPDATE (state,attempts,lease_generation,available_at,lease_until) ON \x60%s\x60.organizer_remember_delivery TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,event_id,rule_id,ordinal,occurrence_id,rule_version,recipient_id,consent_version,planned_at,anchor_at,created_at) ON \x60%s\x60.organizer_remember_occurrences TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,event_id,rule_id,version,rule_json,created_at) ON \x60%s\x60.organizer_remember_rule_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (email_digest,reason,blocked,version,changed_at) ON \x60%s\x60.organizer_mail_suppression TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,event_id,recipient_id,version,enabled,enabled_at,email_digest,verified_at) ON \x60%s\x60.organizer_remember_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,event_id,id,starts_at,remember_changed_at) ON \x60%s\x60.organizer_schedule TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,visibility,index_opt_in,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (id,email_key,locale,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,event_id,revision_id,published_at) ON \x60%s\x60.event_publications TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,event_id,id) ON \x60%s\x60.event_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (workspace_id,event_id,order_id,granted_at,expires_at,revoked_at) ON \x60%s\x60.billing_entitlements TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id) ON \x60%s\x60.billing_orders TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (order_id,merchant,environment,observed_status,refunded_minor) ON \x60%s\x60.billing_payment_bindings TO '%s'@'127.0.0.1';\n" "$db" "$login"
              printf "GRANT SELECT (order_id,workspace_id,event_id,owner_user_id) ON \x60%s\x60.billing_free_grants TO '%s'@'127.0.0.1';\n" "$db" "$login"
              if [[ "$mode" == delivery-timing-links ]]; then
                printf "GRANT SELECT (workspace_id,event_id,version,starts_at,time_zone,created_at) ON \x60%s\x60.organizer_event_timing_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,email_digest,issued_at,expires_at), INSERT (token_digest,email_digest,issued_at,expires_at) ON \x60%s\x60.organizer_mail_unsubscribe_tokens TO '%s'@'127.0.0.1';\n" "$db" "$login"
              fi
            fi
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic Remember delivery or scan grants failed' >&2; return 1
          fi
          make_config "$work/remember-$mode.json" "$db" "$login" "$login_secret" || return 1
        done
        bash scripts/php-strict.sh scripts/remember-queue-restricted-db-lab.php --disposable "$work/$kind.json" "$work/remember-activities.json" "$work/remember-delivery.json" "$work/remember-delivery-timing-links.json" "$work/remember-scan.json" "$root/public" || code=$?
      fi
      if (( code == 0 )); then
        local full_role
        for full_role in organizer_read_127 organizer_content_31 organizer_rsvp owner_events; do
          login=orgfull_$(hex 6) || return 1
          login_secret=$(hex 32) || return 1
          if ! {
            printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$login" "$login_secret"
            case "$full_role" in
              organizer_read_127)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,title) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at,email_key) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,guest_target,share_wishes,version) ON \x60%s\x60.organizer_settings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,capacity,confirmed,status,version) ON \x60%s\x60.organizer_invitations TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,title,starts_at,ends_at,visibility,version) ON \x60%s\x60.organizer_schedule TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,title,description,quantity,priority,status,visibility,link,version) ON \x60%s\x60.organizer_wishlist TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,kind,body,moderation,is_read,archived,created_at,version) ON \x60%s\x60.organizer_inbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,version) ON \x60%s\x60.organizer_notification_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,currency,fund_target,fund_declared,card_unit,card_quantity,card_declared,card_basis) ON \x60%s\x60.organizer_money_goal_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,starts_at,ends_at,time_zone) ON \x60%s\x60.organizer_event_timing_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,rule_id,version,rule_json) ON \x60%s\x60.organizer_remember_rule_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,version) ON \x60%s\x60.organizer_remember_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,recipient_id,occurrence_id,rule_id,ordinal,rule_version,planned_at) ON \x60%s\x60.organizer_remember_occurrences TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (occurrence_id,state,attempts) ON \x60%s\x60.organizer_remember_delivery TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (email_digest,blocked) ON \x60%s\x60.organizer_mail_suppression TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              organizer_content_31)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at,email_key) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version), INSERT (workspace_id,event_id,guest_target,share_wishes,version), UPDATE (guest_target,share_wishes,version) ON \x60%s\x60.organizer_settings TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT DELETE, SELECT (workspace_id,event_id,id,version,capacity,confirmed,status), INSERT (workspace_id,event_id,id,capacity,version), UPDATE (capacity,version) ON \x60%s\x60.organizer_invitations TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT DELETE, SELECT (workspace_id,event_id,id,version,starts_at), INSERT (workspace_id,event_id,id,title,starts_at,ends_at,visibility,version), UPDATE (title,starts_at,ends_at,visibility,version) ON \x60%s\x60.organizer_schedule TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT DELETE, SELECT (workspace_id,event_id,id,version), INSERT (workspace_id,event_id,id,title,description,quantity,priority,status,visibility,link,version), UPDATE (title,description,quantity,priority,status,visibility,link,version) ON \x60%s\x60.organizer_wishlist TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,version), UPDATE (moderation,is_read,archived,version) ON \x60%s\x60.organizer_inbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version), INSERT (workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version), UPDATE (recipient_id,email_digest,verified_at,enabled,enabled_at,version) ON \x60%s\x60.organizer_notification_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,currency), INSERT (workspace_id,event_id,version,actor_id,currency,fund_target,fund_declared,card_unit,card_quantity,card_declared,card_basis,created_at) ON \x60%s\x60.organizer_money_goal_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version,starts_at,time_zone), INSERT (workspace_id,event_id,version,actor_id,starts_at,ends_at,time_zone,created_at) ON \x60%s\x60.organizer_event_timing_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,rule_id,version,rule_json), INSERT (workspace_id,event_id,rule_id,version,actor_id,rule_json,created_at) ON \x60%s\x60.organizer_remember_rule_revisions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,version), INSERT (workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version), UPDATE (recipient_id,email_digest,verified_at,enabled,enabled_at,version) ON \x60%s\x60.organizer_remember_consent TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              organizer_rsvp)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at,locale) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,event_id,id,capacity,confirmed,status,version), UPDATE (confirmed,status,version) ON \x60%s\x60.organizer_invitations TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT INSERT (dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,state,available_at,created_at) ON \x60%s\x60.organizer_outbox TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              owner_events)
                printf "GRANT SELECT (workspace_id,id,owner_user_id,lifecycle,slug,title,visibility,policy_version,created_at,index_opt_in), INSERT (id,workspace_id,owner_user_id,slug,title,lifecycle,visibility,index_opt_in,policy_version,created_at), UPDATE (slug,title,lifecycle,policy_version) ON \x60%s\x60.events TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id,state,email_verified_at) ON \x60%s\x60.users TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (workspace_id,user_id,role,state) ON \x60%s\x60.memberships TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (token_digest,user_id,revoked_at,expires_at) ON \x60%s\x60.sessions TO '%s'@'127.0.0.1';\n" "$db" "$login"
                printf "GRANT SELECT (id) ON \x60%s\x60.workspaces TO '%s'@'127.0.0.1';\n" "$db" "$login"
                ;;
              *) return 1;;
            esac
          } | sql >/dev/null 2>&1; then
            echo 'Synthetic combined organizer role provisioning failed' >&2; return 1
          fi
          make_config "$work/full-$full_role.json" "$db" "$login" "$login_secret" || return 1
        done
        bash scripts/php-strict.sh scripts/organizer-full-restricted-db-lab.php --disposable "$work/$kind.json" "$root/public" "$work" || code=$?
      fi
      ;;
    timing)
      bash scripts/php-strict.sh scripts/published-timing-db-lab.php --disposable "$work/$kind.json" "$root/public" || code=$?
      ;;
    *) return 2;;
  esac
  if (( code == 0 )); then
    rehearse_restore "$kind" "$db" || code=$?
  fi
  return "$code"
}
for kind in identity lifecycle organizer timing remember billing guest admin-oidc publication-admin; do
  printf '\n=== Disposable MariaDB %s ===\n' "$kind"
  if run_lab "$kind"; then
    echo "PASS SQL: $kind"
  else
    failed+=("$kind")
    echo "FAIL SQL: $kind" >&2
  fi
done
if (( ${#failed[@]} > 0 )); then
  printf 'FAILED SQL: %s\n' "${failed[@]}" >&2
  exit 1
fi
echo 'Disposable MariaDB laboratory checks passed; no production approval.'
