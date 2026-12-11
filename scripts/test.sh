#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
# One runtime for the gate, lint and every PHP suite.
PHP_BIN="${PHP_BIN:-php}"
"$PHP_BIN" scripts/check-php.php
"$PHP_BIN" tests/php_runtime.php
find src tests scripts public -type f -name '*.php' -print0 | xargs -0 -r -n1 "$PHP_BIN" -l
"$PHP_BIN" tests/publication_policy.php
"$PHP_BIN" tests/identity.php
"$PHP_BIN" tests/infrastructure.php
"$PHP_BIN" tests/migration_runner.php
"$PHP_BIN" tests/registration.php
"$PHP_BIN" tests/email_verification.php
"$PHP_BIN" tests/password_session.php
"$PHP_BIN" tests/password_reset.php
"$PHP_BIN" tests/sharing.php
"$PHP_BIN" tests/rate_limit.php
"$PHP_BIN" tests/session_transport.php
"$PHP_BIN" tests/identity_gateway.php
"$PHP_BIN" tests/identity_post.php
"$PHP_BIN" tests/identity_http.php
"$PHP_BIN" tests/identity_form.php
"$PHP_BIN" tests/identity_router.php
"$PHP_BIN" tests/goal_progress.php
"$PHP_BIN" tests/rsvp_summary.php
"$PHP_BIN" tests/event_schedule.php
"$PHP_BIN" tests/wishlist.php
"$PHP_BIN" tests/guest_inbox.php
"$PHP_BIN" tests/notification_intent.php
"$PHP_BIN" tests/outbox_policy.php
"$PHP_BIN" tests/organizer_access.php
"$PHP_BIN" tests/organizer_dashboard.php
"$PHP_BIN" tests/organizer_read_store.php
"$PHP_BIN" tests/organizer_rsvp_writer.php
"$PHP_BIN" tests/identity_config.php
"$PHP_BIN" tests/identity_bootstrap.php
"$PHP_BIN" tests/identity_provision.php
"$PHP_BIN" tests/release_layout.php
"$PHP_BIN" tests/identity_entry.php
"$PHP_BIN" tests/schema_topology.php
"$PHP_BIN" tests/schema_columns.php
"$PHP_BIN" tests/schema_integrity.php
"$PHP_BIN" tests/schema_security.php
"$PHP_BIN" tests/mariadb_lab_guard.php
"$PHP_BIN" scripts/migration-plan.php
