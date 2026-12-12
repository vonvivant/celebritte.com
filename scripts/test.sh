#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
# One runtime for the gate, lint and every PHP suite.
export PHP_BIN="${PHP_BIN:-php}"
bash tests/php_strict_runner.sh
bash scripts/php-strict.sh scripts/check-php.php
bash scripts/php-strict.sh tests/php_runtime.php
find src tests scripts public -type f -name '*.php' -print0 | xargs -0 -r -n1 bash scripts/php-strict.sh -l
bash scripts/php-strict.sh tests/publication_policy.php
bash scripts/php-strict.sh tests/identity.php
bash scripts/php-strict.sh tests/infrastructure.php
bash scripts/php-strict.sh tests/database_config_security.php
bash scripts/php-strict.sh tests/migration_runner.php
bash scripts/php-strict.sh tests/registration.php
bash scripts/php-strict.sh tests/email_verification.php
bash scripts/php-strict.sh tests/password_session.php
bash scripts/php-strict.sh tests/password_reset.php
bash scripts/php-strict.sh tests/sharing.php
bash scripts/php-strict.sh tests/rate_limit.php
bash scripts/php-strict.sh tests/session_transport.php
bash scripts/php-strict.sh tests/identity_gateway.php
bash scripts/php-strict.sh tests/identity_post.php
bash scripts/php-strict.sh tests/identity_http.php
bash scripts/php-strict.sh tests/identity_form.php
bash scripts/php-strict.sh tests/identity_router.php
bash scripts/php-strict.sh tests/goal_progress.php
bash scripts/php-strict.sh tests/organizer_money_goals.php
bash scripts/php-strict.sh tests/rsvp_summary.php
bash scripts/php-strict.sh tests/event_schedule.php
bash scripts/php-strict.sh tests/wishlist.php
bash scripts/php-strict.sh tests/guest_inbox.php
bash scripts/php-strict.sh tests/notification_intent.php
bash scripts/php-strict.sh tests/outbox_policy.php
bash scripts/php-strict.sh tests/organizer_outbox.php
bash scripts/php-strict.sh tests/organizer_worker.php
bash scripts/php-strict.sh tests/organizer_notification_consent.php
bash scripts/php-strict.sh tests/smtp_worker_config.php
bash scripts/php-strict.sh tests/organizer_access.php
bash scripts/php-strict.sh tests/organizer_dashboard.php
bash scripts/php-strict.sh tests/organizer_read_store.php
bash scripts/php-strict.sh tests/organizer_rsvp_writer.php
bash scripts/php-strict.sh tests/organizer_content_writer.php
bash scripts/php-strict.sh tests/organizer_settings.php
bash scripts/php-strict.sh tests/organizer_content_router.php
bash scripts/php-strict.sh tests/organizer_router.php
bash scripts/php-strict.sh tests/identity_config.php
bash scripts/php-strict.sh tests/identity_bootstrap.php
bash scripts/php-strict.sh tests/identity_provision.php
bash scripts/php-strict.sh tests/release_layout.php
bash scripts/php-strict.sh tests/identity_entry.php
bash scripts/php-strict.sh tests/schema_topology.php
bash scripts/php-strict.sh tests/schema_columns.php
bash scripts/php-strict.sh tests/schema_integrity.php
bash scripts/php-strict.sh tests/schema_security.php
bash scripts/php-strict.sh tests/mariadb_lab_guard.php
bash scripts/php-strict.sh scripts/migration-plan.php
