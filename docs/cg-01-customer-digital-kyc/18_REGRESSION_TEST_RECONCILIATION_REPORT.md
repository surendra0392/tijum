# 18 — Regression Test Reconciliation Report (CG-01 Final Acceptance)

Forensic reconciliation between Phase 21 baseline (`476` tests), repository commit history (`56c59ca` -> `b36885d` -> `f32ea85` -> `9deeaf9` -> CG-01 Final Acceptance), the **72** git-tracked permanent CI test files, the remaining untracked workspace legacy test files, and **MySQL 8.0.46** concurrency execution.

---

## 1. Baseline & Git History Reconciliation

1. **Phase 21 Baseline (2026-11-13, `docs/phase-21/06_TEST_EXECUTION_AND_REGRESSION_REPORT.md`):** `476` tests (`472` passed, `4` MySQL concurrency tests skipped on SQLite `:memory:`, `4,221` assertions, `0` failures).
2. **Pre-Purge Workspace Growth (up to `56c59ca^` on 2026-11-17):** Test coverage expanded to `143` `*Test.php` files prior to commit `56c59ca` (`chore: remove tests and CI test workflows from repository`), which removed `148` files under `tests/` and `.github/workflows/tests.yml` from git HEAD while untracked copies remained locally on disk.
3. **Why Untracked Inventory Appeared as 66 vs 100 Files:**
   - Default `git status --short` collapses entire untracked subdirectories (e.g., `tests/Feature/Admin/Operations/`, `tests/Feature/Pwa/`) into single folder entries (**66** at `f32ea85`, **71** prior to final CI adoption), whereas `git status --short -uall` / filesystem recursive globbing enumerates all **100** individual `*Test.php` files on disk (`93` pre-`56c59ca` + `7` created locally post-`56c59ca`).
4. **Selective CI Adoption (`b36885d` -> `f32ea85` -> `9deeaf9` -> Final Acceptance):**
   - Commit `9deeaf9` held **67** tracked `*Test.php` files (`464` tests).
   - Final Acceptance remediates all 5 previously failing legacy suites and permanently adopts **5 valid/remediated files** into git-tracked CI (**72** tracked files total), fixing a real CI gap (`MySqlInstantBookingConcurrencyTest.php` was already referenced by `phpunit.mysql.xml.dist` while untracked on disk):
     1. `tests/Feature/Reservations/MySqlInstantBookingConcurrencyTest.php` (5 MySQL concurrency tests — required by `.github/workflows/tests.yml` -> `phpunit.mysql.xml.dist`)
     2. `tests/Feature/Notifications/CompleteNotificationAuditAndIntegrationTest.php`
     3. `tests/Feature/Api/V1/CustomerSupportTicketApiTest.php`
     4. `tests/Feature/Admin/Operations/MarketplaceOperationsTest.php`
     5. `tests/Feature/Customer/WishlistAndDiscoveryFeaturesTest.php`
   - Confirmed `.github/workflows/tests.yml` and `phpunit.mysql.xml.dist` do **not** depend on any scratch file (`scratch/` is used only for local verification runs).

---

## 2. Resolution of the 5 Legacy Test Failures

| Test File | Root Cause & Pre-KYC Baseline Evidence | Final Acceptance Resolution | Result |
|---|---|---|---|
| `CompleteNotificationAuditAndIntegrationTest` | Expected hard-coded `46` events vs `52` after CG-01 added 6 `kyc.*` events; sample vars lacked `document_type` & `verification_reference` — which exposed a **real defect** in `AdminNotificationTemplateController::preview()` lacking those 2 keys. | Updated catalogue count assertion `46 -> 52` + explicit assertions for all 6 `kyc.*` events; added sample vars in test **and** fixed `AdminNotificationTemplateController::preview()`. | **PASS** |
| `CustomerSupportTicketApiTest` | Expected hard-coded `7` categories vs `8` after CG-01R added `kyc_verification_appeal`. | Updated category count assertion `7 -> 8` + added explicit assertion verifying `kyc_verification_appeal` is present in `data.categories`. | **PASS** |
| `MarketplaceOperationsTest` | Pre-existing UTC vs `Asia/Kolkata` timezone bug: `AdminCheckOutController::index()` filters overstays using `CarbonImmutable::now('Asia/Kolkata')->toDateString()`, whereas the test generated dates in UTC (causing an off-by-one overstay count during `00:00–05:30 IST`). | Aligned test date construction in `MarketplaceOperationsTest.php` to `Asia/Kolkata`. | **PASS** |
| `WishlistAndDiscoveryFeaturesTest` | `createRoomTypeWithGender()` created `PropertyRoomType` without attaching an active `PropertyRoom` (`operational_status = Active`), failing bookable room-inventory discovery filtering (`PublicPropertyController` requires active rooms in both committed `HEAD` and current working tree). | Updated `createRoomTypeWithGender()` to attach an active `PropertyRoom`. | **PASS** |
| `AdminProvisioningTest` | Mocked `env='production'` triggered Laravel's `ConfirmableTrait` confirmation prompt when calling `$this->seed(AdminSeeder::class)` non-interactively. | Replaced `$this->seed(AdminSeeder::class)` with non-interactive `$this->artisan('db:seed', ['--class' => AdminSeeder::class, '--force' => true])` (`5/5` passed in isolation). **Left untracked** on disk because committed `AdminSeeder.php` does not yet carry the unrelated working-tree `production` early-return guard. | **PASS** (Untracked) |

---

## 3. Aggregate Final Execution Summary (After Final Code Edits)

| Suite Scope | Files | Total Tests | Passed | Skipped | Failed / Errors | Assertions | Outcome |
|---|---:|---:|---:|---:|---:|---:|---|
| **Targeted 6-File Acceptance Run (`CustomerKycTest` + all 5 legacy suites)** | 6 | 45 | 45 | 0 | 0 | 1,856 | PASS |
| **MySQL 8 Concurrency (`phpunit.mysql.xml.dist` on `tijum_test`, `--fail-on-skipped`)** | 8 | 32 | 32 | 0 | 0 | 185 | PASS (covers 100% of SQLite skips) |
| **Permanent Tracked CI Suite (72 files via `scratch/phpunit.ci.xml` on SQLite `:memory:`)** | 72 | 498 | 466 | 32 | 0 | 5,248 | PASS (`466 + 32 MySQL = 498/498`) |

> Note: Every single skipped test (`32/32`) in the SQLite `:memory:` permanent CI run corresponds 1-for-1 to the 8 MySQL InnoDB lock test files in `phpunit.mysql.xml.dist`, all of which passed (`32/32`, `0 skipped`, `0 failures`) on MySQL 8.0.46 `tijum_test`. Remaining non-adopted untracked test files (95 files after adopting 5) are preserved untouched on disk. The tables below record the baseline 67-file + 100-file inventory captured prior to tracking the 5 newly adopted files (`CompleteNotificationAuditAndIntegrationTest`, `CustomerSupportTicketApiTest`, `MarketplaceOperationsTest`, `WishlistAndDiscoveryFeaturesTest`, `MySqlInstantBookingConcurrencyTest`).

---

## 4. Tracked CI Suites Inventory (67 Files — SQLite `:memory:`)

| Tracked File | Tests | Passed | Skipped | Failed | Status |
|---|---:|---:|---:|---:|---|
| `tests/Feature/Admin/AdminManagementWiringTest.php` | 2 | 2 | 0 | 0 | PASS |
| `tests/Feature/Admin/AdminRazorpayPlatformSettingTest.php` | 4 | 4 | 0 | 0 | PASS |
| `tests/Feature/Admin/PartnerVerification/PartnerVerificationAccessTest.php` | 3 | 3 | 0 | 0 | PASS |
| `tests/Feature/Admin/Properties/PropertyVerificationAccessTest.php` | 3 | 3 | 0 | 0 | PASS |
| `tests/Feature/Api/V1/CustomerReservationAndPaymentApiTest.php` | 6 | 6 | 0 | 0 | PASS |
| `tests/Feature/Api/V1/MobileProductionParityApiTest.php` | 7 | 7 | 0 | 0 | PASS |
| `tests/Feature/Api/V1/OwnerOperationsApiTest.php` | 9 | 9 | 0 | 0 | PASS |
| `tests/Feature/Api/V1/OwnerPropertyManagementApiTest.php` | 6 | 6 | 0 | 0 | PASS |
| `tests/Feature/Api/V1/OwnerRoomAllocationAndReviewsApiTest.php` | 13 | 13 | 0 | 0 | PASS |
| `tests/Feature/Api/V1/Phase5MobileAuthBookingAndGeolocationTest.php` | 6 | 6 | 0 | 0 | PASS |
| `tests/Feature/Api/V1/PhaseM10C1PolicyAndArtifactVerificationTest.php` | 8 | 8 | 0 | 0 | PASS |
| `tests/Feature/Api/V1/PhaseM10C2FinancialAndSlaTest.php` | 6 | 6 | 0 | 0 | PASS |
| `tests/Feature/Api/V1/SessionSeparationAndRevocationTest.php` | 5 | 5 | 0 | 0 | PASS |
| `tests/Feature/AuditRemediationTest.php` | 16 | 16 | 0 | 0 | PASS |
| `tests/Feature/Auth/Admin/AdminAuthenticationTest.php` | 10 | 10 | 0 | 0 | PASS |
| `tests/Feature/Auth/AuthenticationTest.php` | 9 | 9 | 0 | 0 | PASS |
| `tests/Feature/Auth/MultiGuardIsolationTest.php` | 8 | 8 | 0 | 0 | PASS |
| `tests/Feature/Auth/Owner/OwnerAuthenticationTest.php` | 13 | 13 | 0 | 0 | PASS |
| `tests/Feature/Auth/TwoFactorChallengeTest.php` | 2 | 2 | 0 | 0 | PASS |
| `tests/Feature/Financial/FinancialLedgerIntegrityTest.php` | 5 | 5 | 0 | 0 | PASS |
| `tests/Feature/Financial/FinancialReconciliationTest.php` | 5 | 5 | 0 | 0 | PASS |
| `tests/Feature/Financial/MySqlFinancialLedgerConcurrencyTest.php` | 4 | 0 | 4 | 0 | SKIPPED_ON_SQLITE (4 MySQL tests; verified PASS in MySQL 8) |
| `tests/Feature/Financial/MySqlSettlementConcurrencyTest.php` | 7 | 0 | 7 | 0 | SKIPPED_ON_SQLITE (7 MySQL tests; verified PASS in MySQL 8) |
| `tests/Feature/Financial/OwnerFinancialProfileTest.php` | 6 | 6 | 0 | 0 | PASS |
| `tests/Feature/Financial/PartnerCommissionAgreementTest.php` | 5 | 5 | 0 | 0 | PASS |
| `tests/Feature/Financial/RazorpayRouteTransferTest.php` | 54 | 54 | 0 | 0 | PASS |
| `tests/Feature/Financial/RelocationFinancialTreatmentTest.php` | 4 | 4 | 0 | 0 | PASS |
| `tests/Feature/Financial/ReservationCommissionSnapshotTest.php` | 3 | 3 | 0 | 0 | PASS |
| `tests/Feature/Financial/SettlementCalculationTest.php` | 10 | 10 | 0 | 0 | PASS |
| `tests/Feature/Financial/TaxCalculationTest.php` | 4 | 4 | 0 | 0 | PASS |
| `tests/Feature/Kyc/CustomerKycTest.php` | 11 | 11 | 0 | 0 | PASS |
| `tests/Feature/Kyc/MySqlCustomerKycConcurrencyTest.php` | 5 | 0 | 5 | 0 | SKIPPED_ON_SQLITE (5 MySQL tests; verified PASS in MySQL 8) |
| `tests/Feature/Payments/AdminRefundTest.php` | 14 | 14 | 0 | 0 | PASS |
| `tests/Feature/Payments/MySqlPaymentConcurrencyTest.php` | 7 | 0 | 7 | 0 | SKIPPED_ON_SQLITE (7 MySQL tests; verified PASS in MySQL 8) |
| `tests/Feature/Payments/PaymentExpiryTest.php` | 5 | 5 | 0 | 0 | PASS |
| `tests/Feature/Payments/PaymentOrderCreationTest.php` | 11 | 11 | 0 | 0 | PASS |
| `tests/Feature/Payments/PaymentVerificationTest.php` | 6 | 6 | 0 | 0 | PASS |
| `tests/Feature/Payments/PaymentWebhookTest.php` | 10 | 10 | 0 | 0 | PASS |
| `tests/Feature/Payments/RazorpayGatewaySafetyTest.php` | 8 | 8 | 0 | 0 | PASS |
| `tests/Feature/Payments/RefundJournalReconciliationTest.php` | 9 | 9 | 0 | 0 | PASS |
| `tests/Feature/Payments/ReservationPaymentLifecycleTest.php` | 1 | 1 | 0 | 0 | PASS |
| `tests/Feature/Protection/CustomerProtectionCaseTest.php` | 3 | 3 | 0 | 0 | PASS |
| `tests/Feature/Protection/GrievanceRedressalSlaTest.php` | 3 | 3 | 0 | 0 | PASS |
| `tests/Feature/Protection/MySqlRelocationConcurrencyTest.php` | 1 | 0 | 1 | 0 | SKIPPED_ON_SQLITE (1 MySQL tests; verified PASS in MySQL 8) |
| `tests/Feature/Protection/ProtectionAuthorizationTest.php` | 3 | 3 | 0 | 0 | PASS |
| `tests/Feature/Protection/RelocationWorkflowTest.php` | 2 | 2 | 0 | 0 | PASS |
| `tests/Feature/Reservations/MySqlReservationLockingTest.php` | 1 | 0 | 1 | 0 | SKIPPED_ON_SQLITE (1 MySQL tests; verified PASS in MySQL 8) |
| `tests/Feature/Reservations/ReservationAllocationTest.php` | 11 | 11 | 0 | 0 | PASS |
| `tests/Feature/Reservations/ReservationAvailabilityTest.php` | 11 | 11 | 0 | 0 | PASS |
| `tests/Feature/Reservations/ReservationCreationTest.php` | 12 | 12 | 0 | 0 | PASS |
| `tests/Feature/Reservations/ReservationLifecycleAuthorizationTest.php` | 6 | 6 | 0 | 0 | PASS |
| `tests/Feature/Reservations/ReservationPricingTest.php` | 4 | 4 | 0 | 0 | PASS |
| `tests/Feature/Reservations/ReservationTimingTest.php` | 6 | 6 | 0 | 0 | PASS |
| `tests/Feature/Reviews/AdminReviewModerationTest.php` | 5 | 5 | 0 | 0 | PASS |
| `tests/Feature/Reviews/CustomerReviewSubmissionTest.php` | 6 | 6 | 0 | 0 | PASS |
| `tests/Feature/Reviews/OwnerReviewResponseTest.php` | 5 | 5 | 0 | 0 | PASS |
| `tests/Feature/Reviews/ReviewEligibilityTest.php` | 7 | 7 | 0 | 0 | PASS |
| `tests/Feature/Reviews/ReviewRatingCalculationTest.php` | 4 | 4 | 0 | 0 | PASS |
| `tests/Feature/Rewards/Phase4RewardsQualificationAndIntegrityTest.php` | 4 | 4 | 0 | 0 | PASS |
| `tests/Feature/Rewards/RewardsConcurrencySafetyTest.php` | 2 | 2 | 0 | 0 | PASS |
| `tests/Feature/Security/MySqlCustomerRecoveryCodeConcurrencyTest.php` | 2 | 0 | 2 | 0 | SKIPPED_ON_SQLITE (2 MySQL tests; verified PASS in MySQL 8) |
| `tests/Feature/Security/Phase4WebMobileAuthorizationParityTest.php` | 8 | 8 | 0 | 0 | PASS |
| `tests/Feature/Security/PlatformSecurityAuditTest.php` | 8 | 8 | 0 | 0 | PASS |
| `tests/Feature/SeoAndMarketing/SitemapAndRobotsTest.php` | 3 | 3 | 0 | 0 | PASS |
| `tests/Feature/Settings/SecurityTest.php` | 5 | 5 | 0 | 0 | PASS |
| `tests/Unit/ExampleTest.php` | 1 | 1 | 0 | 0 | PASS |
| `tests/Unit/Services/StayTimingPolicyTest.php` | 11 | 11 | 0 | 0 | PASS |

---

## 5. Complete Untracked Workspace Test Inventory (100 Files)

| Untracked File | Origin | Tests | Passed | Skipped | Failed | Classification | Notes |
|---|---|---:|---:|---:|---:|---|---|
| `tests/Feature/CustomerAccountTest.php` | Pre-56c59ca | 12 | 12 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/DashboardTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/DesignSystemTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/ExampleTest.php` | Pre-56c59ca | 1 | 1 | 0 | 0 | `duplicate` | Default Laravel root probe; covered by PublicWebsiteTest & DesignSystemTest. |
| `tests/Feature/PublicWebsiteTest.php` | Pre-56c59ca | 8 | 8 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/AdminProfileTest.php` | Pre-56c59ca | 6 | 6 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Amenities/AmenityVerificationTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Dashboard/AdminDashboardAccessTest.php` | Pre-56c59ca | 7 | 7 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Dashboard/AdminDashboardKpiMetricsTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Dashboard/AdminGlobalSearchTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Dashboard/AdminReportExportTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Dashboard/AdminSystemHealthTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Operations/MarketplaceOperationsTest.php` | Pre-56c59ca | 7 | 6 | 0 | 1 | `requiring investigation` | Pre-existing legacy failure (`stats.overstays` 2 vs 1, post-admin-simplification drift unrelated to KYC). |
| `tests/Feature/Admin/PartnerVerification/PartnerVerificationApprovalTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/PartnerVerification/PartnerVerificationAuditTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/PartnerVerification/PartnerVerificationDocumentsTest.php` | Pre-56c59ca | 1 | 1 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/PartnerVerification/PartnerVerificationRejectionTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/PartnerVerification/PartnerVerificationReviewTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Properties/PropertyVerificationApprovalTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Properties/PropertyVerificationAuditTest.php` | Pre-56c59ca | 1 | 1 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Properties/PropertyVerificationDocumentTest.php` | Pre-56c59ca | 1 | 1 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Properties/PropertyVerificationRejectionTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Properties/PropertyVerificationReviewTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/Support/SupportDeskTest.php` | Pre-56c59ca | 11 | 11 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Admin/System/SystemManagementTest.php` | Pre-56c59ca | 12 | 12 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Api/V1/ApiSecurityAndConfigurationTest.php` | Pre-56c59ca | 6 | 6 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Api/V1/AuthenticationApiTest.php` | Pre-56c59ca | 9 | 9 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Api/V1/AuthForgotPasswordApiTest.php` | Post-56c59ca (untracked) | 6 | 6 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Api/V1/CustomerPaymentLifecycleVerificationTest.php` | Post-56c59ca (untracked) | 8 | 8 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Api/V1/CustomerProtectionAndReviewsApiTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Api/V1/CustomerSupportTicketApiTest.php` | Post-56c59ca (untracked) | 2 | 1 | 0 | 1 | `obsolete` | 1/2 passed; fails L27 expecting 7 support ticket categories whereas CG-01R added 8th category `kyc_verification_appeal`. |
| `tests/Feature/Api/V1/NotificationAndDeviceApiTest.php` | Pre-56c59ca | 6 | 6 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Api/V1/PublicMarketplaceApiTest.php` | Pre-56c59ca | 9 | 9 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Auth/EmailVerificationTest.php` | Pre-56c59ca | 7 | 7 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Auth/PasswordConfirmationTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Auth/PasswordResetTest.php` | Pre-56c59ca | 6 | 6 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Auth/RegistrationTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Auth/VerificationNotificationTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Auth/Admin/AdminProvisioningTest.php` | Pre-56c59ca | 5 | 4 | 0 | 1 | `obsolete` | Pre-existing failure: `ConfirmableTrait` confirmation prompt in simulated `production` env when seeding without interactive confirmation mock. |
| `tests/Feature/Auth/Owner/OwnerEmailVerificationTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Auth/Owner/OwnerPasswordResetTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Auth/Owner/OwnerRegistrationTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/AuthAndUx/CustomerAndPartnerAuthOverhaulTest.php` | Pre-56c59ca | 9 | 9 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Categories/AccommodationCategoryConsolidationTest.php` | Pre-56c59ca | 43 | 43 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Customer/RewardsWebRoutesTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Customer/WishlistAndDiscoveryFeaturesTest.php` | Pre-56c59ca | 7 | 6 | 0 | 1 | `requiring investigation` | Pre-existing legacy failure (`gender_preference=male` discovery fixture unrelated to KYC). |
| `tests/Feature/Notifications/AdminNotificationOperationsTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/CompleteNotificationAuditAndIntegrationTest.php` | Post-56c59ca (untracked) | 12 | 11 | 0 | 1 | `obsolete` | 11/12 passed; fails L181 expecting 46 notification events whereas CG-01 added 6 `kyc.*` events cleanly (total 52; all render with zero unresolved placeholders). |
| `tests/Feature/Notifications/EmailNotificationTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/ExpoReceiptServiceTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/InAppNotificationTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/NotificationDispatcherTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/NotificationPreferenceAndConsentTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/NotificationWebhookTest.php` | Pre-56c59ca | 9 | 9 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/PushNotificationChannelTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/ScheduledNotificationRemindersTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/ServerSmtpEmailSystemTest.php` | Pre-56c59ca | 11 | 11 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/SmsNotificationTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Notifications/WhatsAppNotificationTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/OwnerOperationsModulesTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/OwnerPasswordUpdateTest.php` | Post-56c59ca (untracked) | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Amenities/PropertyAmenityManagementTest.php` | Pre-56c59ca | 6 | 6 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Availability/PropertyAvailabilityManagementTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Onboarding/OwnerBusinessProfileTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Onboarding/OwnerOperatingCitiesTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Onboarding/OwnerVerificationDocumentTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Onboarding/OwnerVerificationStatusTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Onboarding/OwnerVerificationSubmissionTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Properties/PropertyCategoryTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Properties/PropertyCreationTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Properties/PropertyManagementTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Properties/PropertyMediaTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Properties/PropertyRoomTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Properties/PropertyRoomTypeTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Owner/Properties/PropertyVerificationSubmissionTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Performance/DatabaseBenchmarkTest.php` | Pre-56c59ca | 1 | 0 | 1 | 0 | `temporary` | Manual MySQL query/transaction latency benchmark (skips cleanly outside MySQL `*_test`). |
| `tests/Feature/Protection/CustomerCancellationAndRefundTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Public/LocationAutocompleteTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Public/SearchAndDiscoveryTest.php` | Pre-56c59ca | 14 | 14 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Pwa/PwaManifestAndServiceWorkerTest.php` | Post-56c59ca (untracked) | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Pwa/WebPushSubscriptionAndDeliveryTest.php` | Post-56c59ca (untracked) | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Reservations/AdminReservationOversightTest.php` | Pre-56c59ca | 6 | 6 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Reservations/AutomaticBookingConfirmationTest.php` | Pre-56c59ca | 24 | 24 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Reservations/MySqlInstantBookingConcurrencyTest.php` | Pre-56c59ca | 5 | 0 | 5 | 0 | `valid` | MySQL InnoDB concurrency suite already included in `phpunit.mysql.xml.dist` (skips on SQLite; **5/5 PASSED on MySQL 8.0.46 `tijum_test`**). |
| `tests/Feature/Reviews/PublicReviewDisplayAndSearchTest.php` | Pre-56c59ca | 6 | 6 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Reviews/ReviewReportTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Rewards/CentralPromotionPricingAndSettlementTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Rewards/CouponValidationAndHoldTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Rewards/LoyaltyPointsWalletAndLedgerTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Rewards/ReferralAttributionAndQualificationTest.php` | Pre-56c59ca | 6 | 6 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Rewards/RewardsApiEndpointsTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/SeoAndMarketing/BlogPlatformTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/SeoAndMarketing/CategoryConsolidationContentAndRedirectsTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/SeoAndMarketing/CityLandingPagesTest.php` | Pre-56c59ca | 2 | 2 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/SeoAndMarketing/ContentPageCmsTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/SeoAndMarketing/MarketingBannersAndCampaignsTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/SeoAndMarketing/NewsletterAndEmailMarketingTest.php` | Pre-56c59ca | 5 | 5 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/SeoAndMarketing/SeoMetadataTest.php` | Pre-56c59ca | 3 | 3 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/SeoAndMarketing/SeoRedirectsTest.php` | Pre-56c59ca | 4 | 4 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
| `tests/Feature/Settings/ProfileUpdateTest.php` | Pre-56c59ca | 7 | 7 | 0 | 0 | `valid` | Passed cleanly under SQLite (:memory:) |
