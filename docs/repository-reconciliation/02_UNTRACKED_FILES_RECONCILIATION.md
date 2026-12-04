# 02 — Untracked Files Reconciliation (`99` Baseline Files + `1` New Test)

## 1. Non-Test Untracked Files (`4` Reconciled & Committed)

| File | Audit Classification | Resolution | Commit |
|---|---|---|---|
| `app/Support/CustomerPhone.php` | Required application dependency (`CustomerAuthController`, `CustomerProfileController`, `CreateNewUser`, `FortifyServiceProvider`, password resets, profile update, phone migration). Polished `loginNumber()` to return `null` on whitespace/punctuation-only strings. | Committed | `dab6112` |
| `database/migrations/2026_12_03_175128_normalize_and_enforce_unique_customer_phone.php` | Canonicalizes `users.phone`, aborts cleanly on duplicate canonical numbers, and adds unique index on `users.phone`. | Committed | `dab6112` |
| `app/Support/WebPushEndpoint.php` | SSRF allowlist helper required by `WebPushChannel` and `WebPushSubscriptionController`. | Committed | `ccaac6c` |
| `apps/mobile/metro.config.cjs` | Hashes `EXPO_PUBLIC_ENVIRONMENT` & `EXPO_PUBLIC_API_URL` into `config.cacheVersion` to prevent stale Metro environment bundles. | Committed | `ccaac6c` |

## 2. Newly Created Regression Test (`1` Committed)

| File | Coverage | Commit |
|---|---|---|
| `tests/Feature/Auth/CustomerPhoneNormalizationAndMigrationTest.php` | Verifies `CustomerPhone::normalize()` & `loginNumber()` edge cases, migration normalization/nullification, unique phone constraint enforcement, and non-destructive `RuntimeException` rollback when colliding canonical numbers exist (`3` tests). | `dab6112` |

## 3. Untracked Test Suites (`95` Baseline Files -> `94` Adopted, `1` Intentionally Preserved Untracked)

### A. Adopted Regression Suites (`94` files / `482` test methods -> Commit `341b4f4`)
- **Admin (`19` files):** `AdminProfileTest`, `AmenityVerificationTest`, `AdminDashboardAccessTest`, `AdminDashboardKpiMetricsTest`, `AdminGlobalSearchTest`, `AdminReportExportTest`, `AdminSystemHealthTest`, `PartnerVerification{Approval,Audit,Documents,Rejection,Review}Test`, `PropertyVerification{Approval,Audit,Document,Rejection,Review}Test`, `SupportDeskTest`, `SystemManagementTest`
- **API v1 (`7` files):** `ApiSecurityAndConfigurationTest`, `AuthenticationApiTest`, `AuthForgotPasswordApiTest`, `CustomerPaymentLifecycleVerificationTest`, `CustomerProtectionAndReviewsApiTest`, `NotificationAndDeviceApiTest`, `PublicMarketplaceApiTest`
- **Auth & Settings (`11` files):** `AdminProvisioningTest`, `EmailVerificationTest`, `OwnerEmailVerificationTest`, `OwnerPasswordResetTest`, `OwnerRegistrationTest`, `PasswordConfirmationTest`, `PasswordResetTest`, `RegistrationTest`, `VerificationNotificationTest`, `CustomerAndPartnerAuthOverhaulTest`, `ProfileUpdateTest` *(note `AdminProvisioningTest` depends on `AdminSeeder` guard committed in `ccaac6c`; spans `Auth/` `9`, `AuthAndUx/` `1`, `Settings/` `1`)*.
- **Notifications (`12` files):** `AdminNotificationOperationsTest`, `EmailNotificationTest`, `ExpoReceiptServiceTest`, `InAppNotificationTest`, `NotificationDispatcherTest`, `NotificationPreferenceAndConsentTest`, `NotificationWebhookTest`, `PushNotificationChannelTest`, `ScheduledNotificationRemindersTest`, `ServerSmtpEmailSystemTest`, `SmsNotificationTest`, `WhatsAppNotificationTest`.
- **Owner (`16` files):** `OwnerOperationsModulesTest`, `OwnerPasswordUpdateTest`, `PropertyAmenityManagementTest`, `PropertyAvailabilityManagementTest`, `OwnerBusinessProfileTest`, `OwnerOperatingCitiesTest`, `OwnerVerification{Document,Status,Submission}Test`, `PropertyCategoryTest`, `PropertyCreationTest`, `PropertyManagementTest`, `PropertyMediaTest`, `PropertyRoomTest`, `PropertyRoomTypeTest`, `PropertyVerificationSubmissionTest`.
- **Core Marketplace, Protection, PWA, Reviews, Rewards & Web (`21` files):** `AccommodationCategoryConsolidationTest`, `RewardsWebRoutesTest`, `CustomerAccountTest`, `DashboardTest`, `DesignSystemTest`, `ExampleTest` (`Tests\Feature\ExampleTest`, distinct namespace from `Tests\Unit\ExampleTest`), `CustomerCancellationAndRefundTest`, `LocationAutocompleteTest`, `SearchAndDiscoveryTest`, `PublicWebsiteTest`, `PwaManifestAndServiceWorkerTest`, `WebPushSubscriptionAndDeliveryTest`, `AdminReservationOversightTest`, `AutomaticBookingConfirmationTest`, `PublicReviewDisplayAndSearchTest`, `ReviewReportTest`, `CentralPromotionPricingAndSettlementTest`, `CouponValidationAndHoldTest`, `LoyaltyPointsWalletAndLedgerTest`, `ReferralAttributionAndQualificationTest`, `RewardsApiEndpointsTest`.
- **SEO & Marketing (`8` files):** `BlogPlatformTest`, `CategoryConsolidationContentAndRedirectsTest`, `CityLandingPagesTest`, `ContentPageCmsTest`, `MarketingBannersAndCampaignsTest`, `NewsletterAndEmailMarketingTest`, `SeoMetadataTest`, `SeoRedirectsTest`.

*(Verification count: `19 + 7 + 11 + 12 + 16 + 21 + 8 = 94` files adopted cleanly in `341b4f4`.)*

### B. Intentionally Preserved Untracked (`1` file — NOT deleted)
- [`tests/Feature/Performance/DatabaseBenchmarkTest.php`](../../tests/Feature/Performance/DatabaseBenchmarkTest.php): Micro-benchmark executing `25` iterations across 5 InnoDB transaction paths and writing timing metrics to `storage/benchmark_results.json`. Excluded from CI adoption because it skips on SQLite, runs heavy multi-iteration load, and mutates a benchmark artifact; preserved untouched in the local workspace per policy.
