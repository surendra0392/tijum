# CG-08: Automated and Concurrency Test Report

**Document:** `docs/cg-08-stay-extension-modification/11_AUTOMATED_AND_CONCURRENCY_TEST_REPORT.md`
**Test Commit (local main):** `5dc9ced4d5bde64d80228479b23cb6a8c410576d` (incorporating final acceptance fixes over `21fd4ce33dca296a9878a29a4e95591c66c3327f`)

---

## 1. New CG-08 Backend Feature & Concurrency Suites

### 1.1 `tests/Feature/Reservations/Cg08StayExtensionWorkflowTest.php` (`12` tests — PASSED)
1. `test_eligibility_matrix_permits_confirmed_active_stays_and_blocks_ineligible_states` — Verified confirmed awaiting/checked-in stays pass, while unconfirmed/unpaid/checked-out/no-show/review-required/open-case/refund-review/pending-relocation/unallocated/inactive-room/existing-hold/reconciliation stays fail closed.
2. `test_authoritative_quotes_rejects_client_tampering_and_confirms_chained_extensions_instantly` — Verified `Daily`, `Weekly`, `Monthly` pricing, client price/hash tamper `422` rejections, customer room-number omission, sequential daily (`+1d`) then weekly (`+7d`) confirmation, immutable `checkout_date`, monotonic `effective_checkout_date`, and idempotent double-confirm.
3. `test_same_room_continuity_blocks_overlap_conflicts_and_preserves_original_stay` — Verified same-room overlap against subsequent booking or room maintenance block blocks conflicting package even when sibling rooms are free, leaving original stay unharmed.
4. `test_shared_room_partial_capacity_continuity_allows_within_bed_limit_and_blocks_exceeding` — Verified shared-dorm bed counting permits extension within `sharing_capacity` and blocks once beds would overflow.
5. `test_extension_expiry_job_expires_unpaid_hold_and_preserves_original_stay` — Verified `ExpireUnpaidReservationsCommand` / `ReconcileExpiredExtensions` expires overdue holds cleanly without altering `reservations.checkout_date`.
6. `test_extension_webhook_idempotency_and_late_capture_reconciliation` — Verified HMAC-signed Razorpay webhook confirmation, replay idempotency, and post-deadline late-capture routing to `RequiresReconciliation` (`requires_refund_review = true`, original checkout preserved).
7. `test_downstream_fulfillment_reviews_settlements_route_transfers_and_cg07_analytics` — Verified partner checkout cancels pending holds and triggers `already_checked_out`; review eligibility waits for effective checkout; settlement emits `2` distinct items (`BookingPayable` + `StayExtensionPayable`); Razorpay Route dispatches `2` separate `/v1/payments/*/transfers` calls and creates `2` `ProviderTransfer` rows; CG-07 `PartnerAnalyticsService` adds extension revenue without inflating booking count (`confirmedBookings` remains `1`).
8. `test_web_and_api_v1_stay_extension_endpoints_and_authorization` — Verified Web & API v1 routes, cross-user `403` isolation, partner & admin authorization boundaries, hold creation/cancellation, and zero physical room number disclosure to customers.
9. `test_repeated_extensions_continuity_across_checkout_boundary_and_inventory_guards` — Verified chained extensions across original checkout day boundaries and continuous room continuity guards.
10. `test_extension_inventory_destruction_and_room_type_toggle_guards_respect_active_hold` — Verified `TogglePropertyOperationalStatus`, `SavePropertyRoomType`, `DeleteOrDeactivateRoomType`, and `PropertyRoomController::destroy()` block closure/deactivation/destruction while active extension holds or future capacity needs remain.
11. `test_reconciliation_refund_resolves_hold_without_false_quarantine_and_settled_refunded_base_allows_extension_settlement` — Verified full admin refund of a `RequiresReconciliation` extension payment resolves the reconciliation hold & protection case without false `post_settlement_refund` quarantine, and verified unsettled refunded base bookings still settle valid confirmed extensions cleanly.
12. `test_owner_cancelled_extended_stay_relocation_prices_full_nights_and_funds_across_base_and_extension_payments` — Verified owner-cancelled extended stays price full extended nights accurately in `RelocationMatchingService`, preserve UTC `cancelled_at`, and split replacement-stay settlements across both `InitialBooking` and `StayExtension` captured payments.

### 1.2 `tests/Feature/Reservations/MySqlStayExtensionConcurrencyTest.php` (`7` tests — PASSED on MySQL 8)
Registered in `phpunit.mysql.xml.dist`:
1. `test_c1_extension_hold_and_competing_new_reservation_never_overbook`
2. `test_c2_concurrent_extension_creations_allow_only_one_active_hold` (verified with real 2-connection InnoDB row-lock serialization)
3. `test_c3_concurrent_payment_verification_and_webhook_confirm_extension_once`
4. `test_c4_extension_confirmation_vs_partner_checkout_race_protects_checked_out_stay` (verified with real 2-connection InnoDB lock serialization)
5. `test_c5_expiry_reconciliation_never_drops_captured_extension_payment` (verified with real 2-connection InnoDB lock serialization)
6. `test_c6_extension_settlement_creation_under_innodb_lock_never_double_settles` (verified with real 2-connection InnoDB lock serialization)
7. `test_c7_room_swap_during_active_hold_and_reconciliation_refund_resolution_under_mysql_locks` (verified InnoDB `properties` lock serialization on room swap + snapshot refresh + MySQL late-capture reconciliation refund unlock)

---

## 2. Full Backend, Static Analysis & Mobile Verification Results

| Check | Scope / Command | Exact Result |
| --- | --- | --- |
| Full SQLite Suite (Clean Checkout) | `php vendor/bin/phpunit` | `1,037` tests: `993` passed, `44` skipped (MySQL-only tests on SQLite), `0` failed, `12,066` assertions (`168,899ms`) |
| Full SQLite Suite (Working Tree) | `php vendor/bin/phpunit` | `1,038` tests: `993` passed, `45` skipped (44 MySQL concurrency + 1 untracked performance benchmark), `0` failed, `12,066` assertions (`188,550ms`) |
| Full MySQL 8 Concurrency Suite | `php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped` | `44/44` passed, `0` skipped, `0` failed, `240` assertions (`78,559ms` clean checkout; `79,156ms` workspace) |
| CG-08 Workflow & Notification Suites | `Cg08StayExtensionWorkflowTest` + `CompleteNotificationAuditAndIntegrationTest` | `24/24` passed (`1,849` assertions) |
| Laravel Pint Style Check | `composer run lint:check` (`pint --parallel --test`) | `passed` |
| PHPStan Static Analysis | `composer run types:check` (`phpstan analyse`) | `passed`, `0` errors |
| Dependency Security Audits | `composer audit`, root `npm audit`, `apps/mobile` `npm audit` | Composer: `0` advisories; Root npm: `2` pre-existing high dev advisories (`vite-plus <=1.5.0`, `ws 8.0.0-8.22.2`); Mobile npm: `22` pre-existing transitive advisories (1 low, 17 moderate, 3 high, 1 critical); `0` deps modified in CG-08 |
| Web TypeScript & Vite Build | `npm run types:check` & `npm run build` (`vp build`) | Exit `0`, Wayfinder types generated, bundle built cleanly (`29.28s` clean checkout) |
| Mobile TypeScript & ESLint | `apps/mobile`: `npm run types:check` & `npm run lint` | Exit `0`; `0` errors (`1` pre-existing warning in `src/utils/discovery.ts:17`) |
| Mobile Automated Suite | `apps/mobile`: `npm test` (including `cg08StayExtensionParity.test.ts`) | `230/230` passed across `88` suites (`0` failed, `0` skipped) |
| Expo Diagnostics & Web Export | `npx expo install --check`, `npx expo-doctor`, `npx expo export --platform web` | `20/20` Expo Doctor checks passed; dependencies up to date; `2,530` modules bundled for web export |
