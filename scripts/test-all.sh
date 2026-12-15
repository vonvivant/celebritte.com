#!/usr/bin/env bash
# Full local release regression: no production connection, no skipped browser suite.
set -euo pipefail
cd "$(dirname "$0")/.."
export PHP_BIN="${PHP_BIN:-php}"
# Python assertions are part of the test contract; never accept optimized runs.
python3 -c 'import sys; sys.exit("Python optimization disables QA assertions") if sys.flags.optimize else None'
python3 tests/qa_guards.py
bash scripts/php-strict.sh scripts/check-php.php
bash scripts/php-strict.sh scripts/preflight.php
bash scripts/test.sh
python3 tests/qr_decode.py
python3 scripts/studio-manifest.py --projects | bash scripts/php-strict.sh tests/studio_server_parity.php
bash tests/identity_router_http.sh
python3 tests/identity_bootstrap_http.py
python3 tests/locked_entry_http.py
python3 tests/organizer_timezone.py
python3 tests/organizer_filters.py
python3 tests/organizer_attachment_http.py
python3 tests/organizer_http.py
python3 tests/owner_events_filters.py
python3 tests/owner_events_browser.py
python3 tests/private_panel_lifecycle.py
python3 tests/owner_publication_panel.py
node tests/owner_invitation_mail_ui.js
node tests/published_timing_ui.js
python3 tests/guest_main_calendar_ui.py
node scripts/build-guest-view.js
node tests/guest_view.js
node tests/guest_shared_code.js
node tests/guest_invitation_consent_ui.js
node tests/artwork_card.js
python3 tests/artwork_card_browser.py
python3 tests/artwork_export_fixture.py
bash scripts/php-strict.sh tests/artwork_export_process.php
python3 tests/artwork_export_browser.py
node tests/guest_details_ui.js
node tests/remember_history_ui.js
node tests/organizer_mail_ui.js
node tests/studio_server_ui.js
node tests/billing_panel_logic.js
node tests/admin_panel_logic.js
node tests/admin_moderation_panel.js
node tests/admin_rights_panel.js
python3 tests/studio_server_media.py
python3 tests/guest_rsvp_ui.py
python3 tests/guest_inbox_ui.py
python3 tests/backup_artifact.py
python3 tests/backup_stream.py
python3 tests/smtp_transport.py
bash scripts/test-studio.sh --browser
echo 'Local PHP and Studio regressions completed; MariaDB, FPM, hosting and launch gates remain separate.'
