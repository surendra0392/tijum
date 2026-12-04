# 00 — Repository Baseline and Inventory

**Audit Date:** 2026-12-04  
**Workspace:** `d:\Herd\tijum`  
**Active Branch:** `main` (single-branch policy preserved)

---

## 1. Pre-Reconciliation Git Baseline (Observed Before Remediation Edits)

| Item | Observed Baseline Value |
|---|---|
| **Pre-reconciliation local `HEAD`** | `b3557c27f96d17c44da4f7560b3513382920edcb` (`b3557c2`) |
| **Remote `origin/main`** | `b3557c27f96d17c44da4f7560b3513382920edcb` (`b3557c2`) |
| **Branch relationship (`origin/main...HEAD`)** | `0` ahead, `0` behind (`diff = 0 0`) |
| **Staged changes** | `0` |
| **Modified tracked files** | `54` (`53` pre-existing working-tree files + `1` post-push edit to `docs/cg-01-customer-digital-kyc/19_FINAL_ACCEPTANCE_CHECKLIST.md`) |
| **Untracked files** | `99` (`4` non-test files + `95` files under `tests/Feature/`) |

---

## 2. Verified Installed Runtime & Toolchain Versions

| Component | Verified Version |
|---|---|
| **Laravel Framework** | `laravel/framework` `13.45.0` |
| **PHP Constraint / CI Version** | `^8.4 \|\| ^8.5` (CI runs PHP `8.4`) |
| **Inertia Laravel** | `inertiajs/inertia-laravel` `3.7.0` / `@inertiajs/react` `^3.0.0` |
| **Laravel Fortify / Sanctum / Wayfinder** | `1.42.0` / `4.4.0` / `0.1.23` |
| **PHPUnit / Larastan / Pint** | `12.5.43` / `larastan/larastan` `3.14.0` / `laravel/pint` `1.32.2` |
| **React / TypeScript / Tailwind CSS** | `react` `19.2.0` / `typescript` `^5.7.2` / `tailwindcss` `^4.0.0` |
| **Expo / React Native (Mobile)** | `expo` `~55.0.32` / `react-native` `0.83.10` / `react` `19.2.0` |

---

## 3. Baseline Working-Tree Classification

### A. Modified Tracked Files (`54`)
- **Authentication & Phone Normalization (`7`):** `CreateNewUser.php`, `ForgotPasswordController.php`, `CustomerPasswordResetLinkController.php`, `ProfileUpdateRequest.php`, `FortifyServiceProvider.php`, `CustomerSeeder.php`, `AuthenticationTest.php`
- **Security, Financial, Operations, Search & Tests (`46`):** Actions (`7`), Controllers (`13`), Form Requests (`1`), API Resources (`1`), Models (`2`), Services (`10`), Seeders (`2`), Static Analysis (`1` — `phpstan-baseline.neon`), Web UI (`3`), Mobile UI (`4`), Tests & Helpers (`4`: `RelocationFinancialTreatmentTest.php`, `RelocationWorkflowTest.php`, `ReservationAvailabilityTest.php`, `ReservationTestHelpers.php`) *(Note: 46 pre-existing non-auth + 1 KYC doc = 47; total 54 modified tracked files)*
- **Post-push KYC Documentation (`1`):** `docs/cg-01-customer-digital-kyc/19_FINAL_ACCEPTANCE_CHECKLIST.md`

### B. Untracked Non-Test Files (`4`)
- [`app/Support/CustomerPhone.php`](../../app/Support/CustomerPhone.php)
- [`app/Support/WebPushEndpoint.php`](../../app/Support/WebPushEndpoint.php)
- [`database/migrations/2026_12_03_175128_normalize_and_enforce_unique_customer_phone.php`](../../database/migrations/2026_12_03_175128_normalize_and_enforce_unique_customer_phone.php)
- [`apps/mobile/metro.config.cjs`](../../apps/mobile/metro.config.cjs)

### C. Untracked Test Inventory (`95` files under `tests/Feature/`)
- `90` files previously existed in pre-purge repository history (`56c59ca`) + `5` newer suites (`AuthForgotPasswordApiTest.php`, `CustomerPaymentLifecycleVerificationTest.php`, `OwnerPasswordUpdateTest.php`, `PwaManifestAndServiceWorkerTest.php`, `WebPushSubscriptionAndDeliveryTest.php`).
- `94` files are clean, deterministic PHPUnit feature suites (`482` test methods total); `1` file (`tests/Feature/Performance/DatabaseBenchmarkTest.php`) is a manual MySQL benchmark harness writing to `storage/benchmark_results.json`.

### D. Relevant Ignored Working-Tree Entries (Preserved Untouched)
- `.env`, `apps/mobile/.env`, `database/database.sqlite`, `vendor/`, `node_modules/`, `apps/mobile/node_modules/`, `apps/mobile/.expo/`, `apps/mobile/tijum-preview.apk`, `bootstrap/cache/`, `resources/js/actions/`, `resources/js/routes/`, `resources/js/wayfinder/`, `storage/`, `scratch/`, `.agents/`, `AGENTS.md`, `boost.json`, `phpunit.mysql.xml`.
