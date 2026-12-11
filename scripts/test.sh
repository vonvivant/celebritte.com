#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
find src tests scripts public -type f -name '*.php' -print0 | xargs -0 -r -n1 php -l
php tests/publication_policy.php
php tests/identity.php
php tests/infrastructure.php
php tests/migration_runner.php
php tests/registration.php
php tests/email_verification.php
php tests/password_session.php
php tests/password_reset.php
php tests/sharing.php
php tests/rate_limit.php
php tests/session_transport.php
php tests/identity_gateway.php
php tests/identity_post.php
php tests/identity_http.php
php tests/identity_form.php
php tests/identity_router.php
php tests/goal_progress.php
php tests/rsvp_summary.php
php tests/event_schedule.php
php tests/wishlist.php
php tests/guest_inbox.php
php tests/notification_intent.php
php tests/organizer_access.php
php tests/identity_config.php
php tests/identity_bootstrap.php
php tests/identity_provision.php
php tests/release_layout.php
php tests/identity_entry.php
php tests/schema_topology.php
php tests/schema_columns.php
php tests/schema_integrity.php
php tests/schema_security.php
php tests/mariadb_lab_guard.php
php scripts/migration-plan.php
