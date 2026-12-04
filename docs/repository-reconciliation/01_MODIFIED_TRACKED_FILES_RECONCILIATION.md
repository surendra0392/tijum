# 01 — Modified Tracked Files Reconciliation (`54` Files)

Every modified tracked file from the pre-reconciliation working tree was audited line-by-line across the full diff (`3,174` patch lines). All `53` pre-existing code/test changes represent legitimate security, financial integrity, concurrency, RBAC, N+1 performance, or UI/mobile parity fixes; the `54th` modified file (`docs/cg-01-customer-digital-kyc/19_FINAL_ACCEPTANCE_CHECKLIST.md`) is reconciled alongside the final documentation commit.

| Group & File | Purpose & Verified Behavior | Commit |
|---|---|---|
| `app/Actions/Fortify/CreateNewUser.php` | Normalizes registration phone via `CustomerPhone::loginNumber()` (`10`-digit uniqueness). | `dab6112` |
| `app/Http/Controllers/Api/V1/Auth/ForgotPasswordController.php` | Validates phone using `CustomerPhone::loginNumber()` and checks `>= 7` digits. | `dab6112` |
| `app/Http/Controllers/Auth/CustomerPasswordResetLinkController.php` | Normalizes web password-reset phone lookups via `CustomerPhone::loginNumber()`. | `dab6112` |
| `app/Http/Requests/Settings/ProfileUpdateRequest.php` | Canonicalizes profile update phone input via `CustomerPhone::loginNumber()`. | `dab6112` |
| `app/Providers/FortifyServiceProvider.php` | Replaces inline regex with `CustomerPhone::loginNumber()` for Fortify phone login. | `dab6112` |
| `database/seeders/CustomerSeeder.php` | Normalizes seeded customer phones with `CustomerPhone::normalize()`. | `dab6112` |
| `tests/Feature/Auth/AuthenticationTest.php` | Stores canonical `9876543210` in factory setup while testing `+919876543210` login. | `dab6112` |
| `app/Actions/Financial/ApprovePartnerSettlement.php` | Resolves `$fundingReservationId` via `original_reservation_id` for relocated replacements and validates payment reservation match under `lockForUpdate()`. | `ccaac6c` |
| `app/Actions/Financial/ReleasePartnerSettlement.php` | Verifies `$payment->reservation_id === $fundingReservationId` under row lock before releasing Razorpay Route transfer. | `ccaac6c` |
| `app/Actions/Owner/Properties/SavePropertyRoom.php` | Guards room type changes / deactivations using `ReservationAvailabilityService::assertRoomCanBeRemovedFromInventory()` inside transaction lock. | `ccaac6c` |
| `app/Actions/Owner/Properties/UpdatePropertyRoomOperationalStatus.php` | Reuses centralized `assertRoomCanBeRemovedFromInventory()` when transitioning an active room out of active inventory. | `ccaac6c` |
| `app/Actions/Payments/ReconcilePaymentRefund.php` | Closes `CustomerProtectionCase` (linked or open `RefundReview` relocation cases) only after all refunds finish processing (`RefundStatus::Processed`), eliminating premature case closure. | `ccaac6c` |
| `app/Actions/Protection/CreateRelocationOffer.php` | Locks property/room type/source reservation/case in transaction, enforces `RelocationMatchingService::assertSource()` & `destinationEligible()`, recalculates stay pricing server-side. | `ccaac6c` |
| `app/Actions/Protection/ProcessRelocationDecision.php` | Uses `RelocationMatchingService::assertSource()` & `destinationEligible()`, re-throws subsidy ledger failures instead of swallowing exceptions, and transitions case to `CaseStatus::RefundReview` (`relocation_refund_pending`) when difference refund is pending. | `ccaac6c` |
| `app/Http/Controllers/Admin/DashboardController.php` | Validates custom date range bounds (`after_or_equal:from`), enforces granular permission flags (`$canViewFinance`, `$canViewPayments`, `$canViewReservations`, etc.), and gates operations queue/activity feed/metrics. | `ccaac6c` |
| `app/Http/Controllers/Admin/Payments/AdminPaymentController.php` | Enforces `payments.view` gate on `index()`/`show()` and passes `can_view_reservation` prop to UI. | `ccaac6c` |
| `app/Http/Controllers/Admin/Relocations/AdminRelocationController.php` | Replaces raw query/cancel logic with `RelocationMatchingService::findAlternatives()`, locks offer rows, and uses atomic conditional `whereIn('status', [Draft, Offered])->update(...)` on cancel. | `ccaac6c` |
| `app/Http/Controllers/Api/V1/Customer/CustomerProtectionController.php` | Replaces web attachment URLs with 5-minute `URL::temporarySignedRoute('api.v1.customer.case-downloads.show')`, adds `downloadAttachment()` (`Cache-Control: private, no-store`), exposes `relocation_offers`, and adds `decideRelocation()`. | `ccaac6c` |
| `app/Http/Controllers/Api/V1/Owner/OwnerCaseController.php` | Issues 5-minute signed attachment URLs (`api.v1.owner.case-downloads.show`) and implements `downloadAttachment()`. | `ccaac6c` |
| `app/Http/Controllers/Api/V1/Public/PublicPropertyController.php` | Enforces verified active owner, active city/category, active physical rooms, IST date normalization, and batch `loadSearchInventory()`. | `ccaac6c` |
| `app/Http/Controllers/Notifications/WebPushSubscriptionController.php` | Enforces SSRF allowlist via `WebPushEndpoint::isAllowed()` rule on push subscription endpoints. | `ccaac6c` |
| `app/Http/Controllers/Owner/CustomerCases/OwnerRelocationController.php` | Returns explicit error flash + status guard on invalid relocation state transition. | `ccaac6c` |
| `app/Http/Controllers/Owner/Operations/OwnerComplaintsController.php` | Loads pending `Draft` relocation offers (`relocationRequests`) for the owner complaints UI. | `ccaac6c` |
| `app/Http/Controllers/Owner/Reservations/ReservationCheckInOutController.php` | Delegates check-in/check-out/undo mutations to transactional `Reservation::updateAttendance()`. | `ccaac6c` |
| `app/Http/Controllers/Public/NewsletterSubscriptionController.php` | Enforces RFC 8058 two-step unsubscribe: `GET` renders confirmation UI without state mutation; `POST` performs transactional `lockForUpdate()` unsubscribe. | `ccaac6c` |
| `app/Http/Requests/Admin/Payments/CreateAdminRefundRequest.php` | Restricts refund authorization to `Admin::canRefundPayments()`. | `ccaac6c` |
| `app/Http/Resources/Api/V1/OwnerProfileResource.php` | Exposes boolean `can_publish_properties` matching mobile `OwnerProfile` contract. | `ccaac6c` |
| `app/Models/Admin.php` | Adds `canRefundPayments()` (`refunds.manage` or `bookings.manage`). | `ccaac6c` |
| `app/Models/Reservation.php` | Implements transactional `updateAttendance()` with `lockForUpdate()` and `ReservationStatus::Confirmed` / deadline guards. | `ccaac6c` |
| `app/Services/Admin/AdminActivityFeedService.php` | Gates activity slices by admin permissions (`$canViewFinance`, `$canViewReservations`, `$canViewProtection`, `$canViewPartners`, `$canViewReviews`). | `ccaac6c` |
| `app/Services/Admin/AdminDashboardMetricsService.php` | Uses `subMonthNoOverflow()`, guards empty reversed date range (`end < start`), and redacts payment/revenue/commission metrics unless `$canViewFinance`. | `ccaac6c` |
| `app/Services/Admin/AdminGlobalSearchService.php` | Requires `payments.view` in addition to finance access for global payment search and uses `route('admin.payments.show', $p)`. | `ccaac6c` |
| `app/Services/Admin/AdminOperationsQueueService.php` | Gates `payment_operations` (`$canViewPayments`) and `financial_operations` (`$canViewFinance`). | `ccaac6c` |
| `app/Services/Financial/SettlementCalculationService.php` | Allows eligible relocated replacement bookings to settle against original reservation's captured payment while blocking replacement settlement while source has pending refunds or open protection cases. | `ccaac6c` |
| `app/Services/Notifications/Channels/WebPushChannel.php` | Revokes non-allowlisted endpoints via `WebPushEndpoint::isAllowed()` and disables HTTP redirects (`withoutRedirecting()`). | `ccaac6c` |
| `app/Services/PropertySearchCustomerData.php` | Accepts preloaded `$inventory` batch to eliminate N+1 room/block/reservation queries during search. | `ccaac6c` |
| `app/Services/PropertySearchService.php` | Removes silent locality fallback (`locality_fallback: false`) and batch-loads search inventory via `loadSearchInventory()`. | `ccaac6c` |
| `app/Services/Protection/RelocationMatchingService.php` | Centralizes `assertSource()`, `destinationEligible()`, and exposes `calculateStayPrice()`. | `ccaac6c` |
| `app/Services/ReservationAvailabilityService.php` | Adds `loadSearchInventory()` and `assertRoomCanBeRemovedFromInventory()` helper. | `ccaac6c` |
| `database/seeders/AdminSeeder.php` | Guards seeding strictly to `app()->environment(['local', 'testing'])` and uses `firstOrCreate` so existing credentials are never overwritten. | `ccaac6c` |
| `database/seeders/DatabaseSeeder.php` | Moves `AdminSeeder::class` under `app()->environment(['local', 'testing'])` alongside demo/test seeders. | `ccaac6c` |
| `phpstan-baseline.neon` | Removes resolved obsolete `RelocationMatchingService::$pricing` baseline entry. | `ccaac6c` |
| `resources/js/pages/admin/payments/show.tsx` | Respects `can_view_reservation` prop and switches links/forms to Wayfinder (`showReservation`, `refundPayment.form`). | `ccaac6c` |
| `resources/js/pages/owner/complaints/index.tsx` | Adds pending `Relocation requests` accept/decline cards wired to `respondToRelocation.form`. | `ccaac6c` |
| `resources/js/pages/public/newsletter/unsubscribed.tsx` | Renders two-step confirmation form (`POST`) when `!unsubscribed` and confirmed message when unsubscribed. | `ccaac6c` |
| `apps/mobile/app/(customer)/support/[reference].tsx` | Renders relocation offers with accept/decline API actions and signed attachment download button. | `ccaac6c` |
| `apps/mobile/app/(partner)/cases/[reference].tsx` | Replaces `<Image>` attachment preview with authenticated/signed `Linking.openURL()` download button. | `ccaac6c` |
| `apps/mobile/app/(partner)/dashboard.tsx` | Routes incomplete partner KYC/onboarding card to `/owner/onboarding` in the partner web portal. | `ccaac6c` |
| `apps/mobile/app/(partner)/properties/create.tsx` | Uses `owner?.can_publish_properties` instead of `owner?.is_verified`. | `ccaac6c` |
| `tests/Support/ReservationTestHelpers.php` | Adds protected `createCapturedPayment(Reservation $reservation)` helper needed by `CompleteNotificationAuditAndIntegrationTest.php` and `RelocationFinancialTreatmentTest.php`. | `ccaac6c` |
| `tests/Feature/Financial/RelocationFinancialTreatmentTest.php` | Adds `test_replacement_settlement_uses_original_capture`. | `ccaac6c` |
| `tests/Feature/Protection/RelocationWorkflowTest.php` | Covers owner `relocationRequests` Inertia prop, mobile case `relocation_offers` API, and `CaseStatus::RefundReview` intermediate transition. | `ccaac6c` |
| `tests/Feature/Reservations/ReservationAvailabilityTest.php` | Adds `test_editing_an_active_room_cannot_remove_booked_inventory`. | `ccaac6c` |
| `docs/cg-01-customer-digital-kyc/19_FINAL_ACCEPTANCE_CHECKLIST.md` | Updated to link completed clean-checkout reconciliation and preserved CI gate status. | Documentation commit |
