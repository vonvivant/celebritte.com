#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
# Acceptance must use the same PHP branch as production, including nested CLI tests.
php scripts/require-php85.php
find src tests scripts public -type f -name '*.php' -print0 | xargs -0 -r -n1 php -l
# Capture diagnostics so a deprecation fails acceptance even if PHP exits successfully.
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
run_php() {
    local status=0
    php -d error_reporting=-1 -d display_errors=stderr -d log_errors=0 "$@" >"$work/output" 2>&1 || status=$?
    cat "$work/output"
    if grep -Eq '(^|[[:space:]])(PHP )?(Deprecated|Warning|Notice):' "$work/output"; then
        echo "PHP diagnostic blocks acceptance: $1" >&2
        return 1
    fi
    return "$status"
}
run_php tests/runtime_policy.php
run_php tests/publication_policy.php
run_php tests/identity.php
run_php tests/infrastructure.php
run_php tests/migration_runner.php
run_php tests/registration.php
run_php tests/email_verification.php
run_php tests/password_session.php
run_php tests/password_reset.php
run_php tests/sharing.php
run_php tests/rate_limit.php
run_php tests/session_transport.php
run_php tests/identity_gateway.php
run_php tests/identity_post.php
run_php tests/identity_http.php
run_php tests/identity_form.php
run_php tests/identity_router.php
run_php tests/goal_progress.php
run_php tests/rsvp_summary.php
run_php tests/event_schedule.php
run_php tests/wishlist.php
run_php tests/guest_inbox.php
run_php tests/notification_intent.php
run_php tests/organizer_access.php
run_php tests/organizer_dashboard.php
run_php tests/identity_config.php
run_php tests/identity_bootstrap.php
run_php tests/identity_provision.php
run_php tests/release_layout.php
run_php tests/identity_entry.php
run_php tests/schema_topology.php
run_php tests/schema_columns.php
run_php tests/schema_integrity.php
run_php tests/schema_security.php
run_php tests/mariadb_lab_guard.php
run_php scripts/migration-plan.php
