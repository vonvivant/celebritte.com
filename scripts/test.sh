#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
# One runtime for the gate, lint and every PHP suite.
export PHP_BIN="${PHP_BIN:-php}"
bash tests/php_strict_runner.sh
bash scripts/php-strict.sh scripts/check-php.php
bash scripts/php-strict.sh tests/php_runtime.php
bash scripts/php-strict.sh tests/php85_curl_policy.php
find src tests scripts public -type f -name '*.php' -print0 | xargs -0 -r -n1 bash scripts/php-strict.sh -l
# Independent processes: continue collecting failures after the runtime/lint gates.
failed=()
passed=0
for suite in \
  tests/publication_policy.php \
  tests/price_quote.php \
  tests/payment_reconciliation.php \
  tests/billing_checkout.php \
  tests/billing_dispatch.php \
  tests/mercadopago.php \
  tests/mercadopago_dispatch.php \
  tests/mercadopago_inbox.php \
  tests/mercadopago_config.php \
  tests/owner_billing_router.php \
  tests/billing_reconciliation_store.php \
  tests/free_publication.php \
  tests/publication_snapshot.php \
  tests/guest_access.php \
  tests/guest_invitation_delivery.php \
  tests/guest_invitation_mail_store.php \
  tests/invitation_recipient_consent.php \
  tests/invitation_recipient_consent_router.php \
  tests/guest_rsvp.php \
  tests/guest_rsvp_router.php \
  tests/published_event_reader.php \
  tests/publication_clock.php \
  tests/public_event_html.php \
  tests/public_card_routes.php \
  tests/artwork_card_routes.php \
  tests/artwork_download_routes.php \
  tests/guest_artwork_routes.php \
  tests/guest_details_projection.php \
  tests/guest_event_router.php \
  tests/publication_runtime.php \
  tests/owner_publication_router.php \
  tests/publication_lab_entry.php \
  tests/studio_server_drafts.php \
  tests/studio_png.php \
  tests/event_publication.php \
  tests/identity.php \
  tests/oidc_jwt.php \
  tests/oidc_flow.php \
  tests/federated_account_fence.php \
  tests/admin_security.php \
  tests/admin_moderation.php \
  tests/admin_seed_quota.php \
  tests/admin_offer_terms.php \
  tests/admin_http.php \
  tests/free_campaign_selector.php \
  tests/infrastructure.php \
  tests/database_config_security.php \
  tests/migration_runner.php \
  tests/registration.php \
  tests/email_verification.php \
  tests/identity_mail_vault.php \
  tests/identity_mail_config.php \
  tests/private_lab_dispatcher.php \
  tests/password_session.php \
  tests/password_reset.php \
  tests/sharing.php \
  tests/public_sitemap.php \
  tests/public_sitemap_store.php \
  tests/sitemap_partitions.php \
  tests/calendar_public.php \
  tests/rate_limit.php \
  tests/rate_limit_contention.php \
  tests/rate_limit_noop.php \
  tests/logout_quota.php \
  tests/logout_gateway_isolated.php \
  tests/session_transport.php \
  tests/identity_gateway.php \
  tests/identity_post.php \
  tests/identity_http.php \
  tests/identity_form.php \
  tests/preauth_tabs.php \
  tests/identity_router.php \
  tests/goal_progress.php \
  tests/organizer_money_goals.php \
  tests/owner_events.php \
  tests/owner_events_router.php \
  tests/rsvp_summary.php \
  tests/organizer_rsvp_csv.php \
  tests/event_schedule.php \
  tests/event_timing.php \
  tests/event_timing_calendar.php \
  tests/published_event_calendar.php \
  tests/published_event_timing.php \
  tests/remember_planner.php \
  tests/remember_utc_bounds.php \
  tests/remember_rules.php \
  tests/remember_consent.php \
  tests/remember_materializer.php \
  tests/remember_delivery_policy.php \
  tests/remember_delivery_queue.php \
  tests/organizer_mail_suppression.php \
  tests/organizer_unsubscribe.php \
  tests/remember_history.php \
  tests/remember_scan.php \
  tests/remember_preview_router.php \
  tests/remember_mutation_router.php \
  tests/organizer_calendar.php \
  tests/guest_agenda_calendar.php \
  tests/wishlist.php \
  tests/organizer_wishlist_csv.php \
  tests/guest_inbox.php \
  tests/guest_inbox_store.php \
  tests/guest_inbox_router.php \
  tests/notification_intent.php \
  tests/outbox_policy.php \
  tests/organizer_outbox.php \
  tests/organizer_worker.php \
  tests/organizer_notification_consent.php \
  tests/smtp_worker_config.php \
  tests/organizer_access.php \
  tests/organizer_dashboard.php \
  tests/organizer_read_store.php \
  tests/organizer_rsvp_writer.php \
  tests/organizer_content_writer.php \
  tests/organizer_settings.php \
  tests/organizer_content_router.php \
  tests/organizer_router.php \
  tests/identity_config.php \
  tests/identity_bootstrap.php \
  tests/identity_provision.php \
  tests/release_layout.php \
  tests/identity_entry.php \
  tests/schema_topology.php \
  tests/schema_columns.php \
  tests/schema_integrity.php \
  tests/schema_security.php \
  tests/mariadb_lab_guard.php \
  scripts/migration-plan.php; do
  code=0
  bash scripts/php-strict.sh "$suite" || code=$?
  if (( code != 0 )); then
    failed+=("$suite (exit $code)")
    printf 'FAIL PHP: %s (exit %s)\n' "$suite" "$code" >&2
  else
    passed=$((passed+1))
  fi
done
printf 'PHP suites passed: %s; failed: %s\n' "$passed" "${#failed[@]}"
if (( ${#failed[@]} > 0 )); then
  printf 'FAILED PHP: %s\n' "${failed[@]}" >&2
  exit 1
fi
