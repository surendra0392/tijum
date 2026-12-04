# 04 — Application Dependency Closure Audit

All cross-file symbols, route handlers, mobile/web API contracts, and test helpers across the workspace were verified for complete dependency closure in Git at `341b4f41140f7b3d0280542c9f8d0f49b232d7bd`.

---

## 1. `App\Support\CustomerPhone` Closure (`10` Files + Already-Committed Callers)

| Component | Role | Git State at `341b4f4` |
|---|---|---|
| `app/Support/CustomerPhone.php` | Canonical `normalize()` + strict `loginNumber()` (`null` for non-digits & punctuation-only inputs). | Tracked (`dab6112`) |
| `app/Http/Controllers/Api/V1/Auth/CustomerAuthController.php` | Mobile register & login normalization (`L42`, `L129`). | Tracked (`f32ea85`) |
| `app/Http/Controllers/Api/V1/Customer/CustomerProfileController.php` | Mobile profile update phone normalization (`L41`). | Tracked (`f32ea85`) |
| `app/Actions/Fortify/CreateNewUser.php` | Web customer registration canonical phone storage. | Tracked (`dab6112`) |
| `app/Providers/FortifyServiceProvider.php` | Web Fortify authentication phone lookup. | Tracked (`dab6112`) |
| `app/Http/Controllers/Auth/CustomerPasswordResetLinkController.php` | Web forgot-password phone lookup. | Tracked (`dab6112`) |
| `app/Http/Controllers/Api/V1/Auth/ForgotPasswordController.php` | Mobile forgot-password phone lookup & min-length validation. | Tracked (`dab6112`) |
| `app/Http/Requests/Settings/ProfileUpdateRequest.php` | Web profile update canonicalization & uniqueness rule. | Tracked (`dab6112`) |
| `database/seeders/CustomerSeeder.php` | Seeds canonical 10-digit customer phone numbers. | Tracked (`dab6112`) |
| `database/migrations/2026_12_03_175128_normalize_and_enforce_unique_customer_phone.php` | Migrates existing `users.phone` column cleanly before unique index creation. | Tracked (`dab6112`) |
| `tests/Feature/Auth/AuthenticationTest.php` & `CustomerPhoneNormalizationAndMigrationTest.php` | Covers login normalization, edge cases, and migration safety. | Tracked (`dab6112`) |

---

## 2. `App\Support\WebPushEndpoint` SSRF Closure (`4` Files)

- `app/Support/WebPushEndpoint.php` (created in `ccaac6c`) -> enforced on input by `app/Http/Controllers/Notifications/WebPushSubscriptionController.php` and enforced on delivery + HTTP redirect suppression (`withoutRedirecting()`) by `app/Services/Notifications/Channels/WebPushChannel.php`, regression-tested by `tests/Feature/Pwa/WebPushSubscriptionAndDeliveryTest.php` (`341b4f4`).

---

## 3. Signed Case Downloads & Relocation Decision Closure

- `routes/api.php` (`L45`, `L46`, `L143`):
  - `GET api/v1/owner/case-downloads/{reference}/{message}` (`api.v1.owner.case-downloads.show`) -> `OwnerCaseController::downloadAttachment` (`ccaac6c`)
  - `GET api/v1/customer/case-downloads/{reference}/{message}` (`api.v1.customer.case-downloads.show`) -> `CustomerProtectionController::downloadAttachment` (`ccaac6c`)
  - `POST api/v1/customer/relocations/{relocation}/decision` (`api.v1.customer.relocations.decision`) -> `CustomerProtectionController::decideRelocation` (`ccaac6c`) -> consumed by `apps/mobile/src/api/customer.ts` (`decideRelocation`) & `apps/mobile/app/(customer)/support/[reference].tsx` (`ccaac6c`).
- Owner portal relocation offer UI closure: `OwnerComplaintsController::index()` passes `relocationRequests` prop consumed by `resources/js/pages/owner/complaints/index.tsx` posting via Wayfinder `respondToRelocation.form` to `owner.relocations.respond` (`OwnerRelocationController`), covered by `RelocationWorkflowTest.php` (`ccaac6c`).
- Route compilation verification: `php artisan route:list --json` compiled **`649`** local routes (`0` missing class/method pairs) and **`646`** clean-checkout routes (`ROUTE_COUNT=646`, `0` errors).

---

## 4. `AdminSeeder`, Newsletter, Mobile & Test Helper Closures

- **`AdminSeeder` / `AdminProvisioningTest`:** `AdminSeeder::run()` and `DatabaseSeeder::run()` restrict default seeding to `local`/`testing` environments (`ccaac6c`), unblocking `AdminProvisioningTest::test_production_admin_seeder_leaves_existing_admin_credentials_untouched` (`341b4f4`).
- **RFC 8058 Newsletter Unsubscribe:** `routes/web.php` (`GET|POST /unsubscribe/{token}`) -> `NewsletterSubscriptionController::unsubscribe()` (`GET` confirmation view / `POST` transactional opt-out) -> `resources/js/pages/public/newsletter/unsubscribed.tsx` -> `NewsletterAndEmailMarketingTest` (`ccaac6c`, `341b4f4`).
- **Mobile Partner Publishing Flag:** `OwnerProfileResource` emits `can_publish_properties` (`ccaac6c`) -> typed in `apps/mobile/src/api/types.ts` -> read by `apps/mobile/app/(partner)/properties/create.tsx` (`ccaac6c`).
- **Mobile Metro Env Cache Isolation:** `apps/mobile/metro.config.cjs` hashes `EXPO_PUBLIC_ENVIRONMENT` + `EXPO_PUBLIC_API_URL` (`ccaac6c`), verified by `npx expo-doctor` (`20/20`) and `npx expo export --platform web` (`2,529` modules bundled cleanly).
- **`ReservationTestHelpers::createCapturedPayment`:** Added in `ccaac6c`, closing `CompleteNotificationAuditAndIntegrationTest.php` and `RelocationFinancialTreatmentTest.php`.
