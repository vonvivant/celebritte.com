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
# Prerequisites above are hard gates. After them, independent suites still run on failure.
# Preserve the nonzero final status; never mistake a partial run for acceptance.
failed=()
passed=0
run_case() {
  local label=$1
  shift
  local code=0
  printf '\n=== %s ===\n' "$label"
  "$@" || code=$?
  if (( code != 0 )); then
    failed+=("$label (exit $code)")
    printf 'FAIL %s (exit %s)\n' "$label" "$code" >&2
  else
    passed=$((passed+1))
  fi
}
run_case test.sh bash scripts/test.sh
run_case qr_decode.py python3 tests/qr_decode.py
run_case studio-server-parity bash -o pipefail -c 'python3 scripts/studio-manifest.py --projects | bash scripts/php-strict.sh tests/studio_server_parity.php'
run_case identity_router_http.sh bash tests/identity_router_http.sh
run_case identity_bootstrap_http.py python3 tests/identity_bootstrap_http.py
run_case locked_entry_http.py python3 tests/locked_entry_http.py
run_case organizer_timezone.py python3 tests/organizer_timezone.py
run_case organizer_main_date_browser.py python3 tests/organizer_main_date_browser.py
run_case organizer_filters.py python3 tests/organizer_filters.py
run_case organizer_attachment_http.py python3 tests/organizer_attachment_http.py
run_case organizer_http.py python3 tests/organizer_http.py
run_case owner_events_filters.py python3 tests/owner_events_filters.py
run_case owner_events_browser.py python3 tests/owner_events_browser.py
run_case private_panel_lifecycle.py python3 tests/private_panel_lifecycle.py
run_case owner_publication_panel.py python3 tests/owner_publication_panel.py
run_case owner_invitation_mail_ui.js node tests/owner_invitation_mail_ui.js
run_case published_timing_ui.js node tests/published_timing_ui.js
run_case guest_main_calendar_ui.py python3 tests/guest_main_calendar_ui.py
run_case build-guest-view.js node scripts/build-guest-view.js
run_case guest_view.js node tests/guest_view.js
run_case guest_shared_code.js node tests/guest_shared_code.js
run_case guest_invitation_consent_ui.js node tests/guest_invitation_consent_ui.js
run_case artwork_card.js node tests/artwork_card.js
run_case artwork_card_browser.py python3 tests/artwork_card_browser.py
run_case artwork_export_fixture.py python3 tests/artwork_export_fixture.py
run_case artwork_export_process.php bash scripts/php-strict.sh tests/artwork_export_process.php
run_case artwork_export_browser.py python3 tests/artwork_export_browser.py
run_case guest_details_ui.js node tests/guest_details_ui.js
run_case remember_history_ui.js node tests/remember_history_ui.js
run_case organizer_mail_ui.js node tests/organizer_mail_ui.js
run_case studio_server_ui.js node tests/studio_server_ui.js
run_case billing_panel_logic.js node tests/billing_panel_logic.js
run_case admin_panel_logic.js node tests/admin_panel_logic.js
run_case admin_moderation_panel.js node tests/admin_moderation_panel.js
run_case admin_rights_panel.js node tests/admin_rights_panel.js
run_case studio_server_media.py python3 tests/studio_server_media.py
run_case guest_rsvp_ui.py python3 tests/guest_rsvp_ui.py
run_case guest_inbox_ui.py python3 tests/guest_inbox_ui.py
run_case backup_artifact.py python3 tests/backup_artifact.py
run_case backup_stream.py python3 tests/backup_stream.py
run_case backup_set.py python3 tests/backup_stream.py
run_case smtp_transport.py python3 tests/smtp_transport.py
run_case test-studio.sh bash scripts/test-studio.sh --browser
printf '\nQA suites passed: %s; failed: %s\n' "$passed" "${#failed[@]}"
if (( ${#failed[@]} > 0 )); then
  printf 'FAILED: %s\n' "${failed[@]}" >&2
  exit 1
fi
echo 'Local PHP and Studio regressions completed; MariaDB, FPM, hosting and launch gates remain separate.'
