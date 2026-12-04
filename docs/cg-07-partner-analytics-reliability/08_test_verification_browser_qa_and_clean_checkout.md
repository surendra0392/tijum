# CG-07: Test Verification, Browser QA & Clean-Checkout Evidence

## 1. CG-07 Automated Regression Suites Added

1. `tests/Feature/Owner/Cg07PartnerAnalyticsAndSettlementsTest.php` (`3` test cases):
   - Reconciled partner web + API v1 dashboard analytics (`Asia/Kolkata` range filtering, split-room unique booking counts, settlement status separation, reversal netting, weighted ratings, cross-owner `property_id` `403` IDOR block, zero-fill trend points).
   - Settlement list/detail/statement redaction (`admin_notes` hidden, masked bank details, `refund_deduction_minor`, owner-wide agreement null safety).
   - Review unanswered counts excluding rejected responses + API v1 canonical rating meta.
2. `tests/Feature/Admin/Cg07PartnerReliabilityMonitoringTest.php` (`3` test cases):
   - RBAC protection (`403` for unauthorized admin roles, `200` for authorized roles) + platform scorecard KPIs & `Insufficient data` zero-signal verified property inclusion.
   - Admin `fault_attribution` transition auditing (`fault_verified_by_admin_id`, `fault_verified_at`), verified honored vs legacy unrecorded separation, customer fault exclusion, property detail `Reliability & Incidents` prop, admin dashboard `reliabilitySummary`.
   - `partner-reliability` CSV report export integrity.
3. `apps/mobile/__tests__/cg07PartnerAnalyticsParity.test.ts` (`4` assertions groups):
   - Verifies Mobile `OwnerApi` filter/types, Partner Dashboard range/property/trend UI & palette compliance, Settlement list/detail parity, Reservation horizontal stage tabs, and Financial Profile `'active'` + edit-lock + GST Composition Scheme parity.

## 2. Post-Final-Edit Verification Results (Workspace `d:\Herd\tijum` & Clean Checkout `D:\tijum-ci-verify`)

| Check | Workspace (`115e715`) | Isolated Clean Checkout (`D:\tijum-ci-verify` @ `115e715`) |
|---|---|---|
| `composer run lint:check` (Pint) | Passed (`0` errors) | Passed (`0` errors) |
| `composer run types:check` (PHPStan) | Passed (`0` errors) | Passed (`0` errors) |
| `composer audit --no-interaction` | Passed (`0` advisories) | — |
| `php artisan route:list` total count | `657` total (`619` non-vendor) | `657` total (identical) |
| `php vendor/bin/phpunit` (SQLite) | `1,019` tests: `981` passed, `38` skipped (incl. 1 untracked benchmark), `11,748` assertions | `1,018` tracked tests: `981` passed, `37` skipped (MySQL suite), `11,748` assertions |
| `php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped` (MySQL 8.0) | `37/37` passed (`205` assertions) | `37/37` passed (`205` assertions) after `migrate:fresh --force` |
| Web `npm run types:check` (`tsc --noEmit`) | Passed (`0` errors) | Passed (`0` errors) |
| Web `npx vp lint resources/js` | Passed (`0` warnings, `0` errors across `336` files) | Passed (`0` warnings, `0` errors across `336` files) |
| Web `npm run build` | Passed (`2,724` modules) | Passed (`2,724` modules) |
| Mobile `npm run types:check` & `lint` | `tsc` `0` errors; ESLint `0` errors (`1` pre-existing warning in `discovery.ts`) | `tsc` `0` errors; ESLint `0` errors (`1` pre-existing warning in `discovery.ts`) |
| Mobile `npm test` | `227/227` passed across `87` suites | `227/227` passed across `87` suites |
| Mobile `npx expo install --check` & `npx expo-doctor` | `expo install` up to date; `20/20` checks passed | `20/20` checks passed |
| Mobile `npx expo export --platform web` | Passed (`2,530` bundled modules) | — |

## 3. Interactive Browser QA Evidence (`http://127.0.0.1:8099`)

Isolated SQLite QA instance verified live in headless browser across Desktop (`1280x800`) and Mobile (`390x844`), light/dark modes, with **0 console errors** and **0 horizontal page overflow**:
- **Partner Portal:** `/owner/login`, `/owner/dashboard` (KPIs, trend SVG, filters, `/owner/settlements` links), `/owner/settlements`, `/owner/settlements/SET-QA-TP01`, `/owner/settlements/SET-QA-TP01/statement` (`<tfoot>` single-line `- ₹135.00` & `- ₹100.00` verified after `whitespace-nowrap` fix).
- **Admin Portal:** `/admin/login`, `/admin/two-factor-challenge`, `/admin/dashboard` (`Customer Protection & Partner Reliability` card strip), `/admin/reliability` (re-verified post-fix: `50.0% (1/2)` Verified Stay Honored Rate, `1` Confirmed Partner Failures, `1` Unresolved/Unverified Cases, `0` Partner-Caused Relocations `Subsidy cost: ₹0`; both `Sunrise Residency Hyderabad` (`50.0% (1/2)`) and `Deccan Co-Living Hub` (`Insufficient data`) visible), `/admin/properties/1`, `/admin/properties/2`, `/admin/customer-cases/CPC-QA-701` (Fault Attribution selector & audit).
- Temporary QA daemon (`php -S 127.0.0.1:8099`) and `D:\tijum-ci-verify` clone were completely torn down cleanly after verification.

## 4. Authorized Push & Remote GitHub Actions CI Verification

- **Pushed SHA (`main` === `origin/main`):** `2b26d6e6ce51582345f153a26bf0043b4bf5564e` (fast-forward from `1d947167f8f1dddf329e6af44c6635a3de0ef881`)
- **Workflow Run:** [#47401745718](https://github.com/surendra0392/tijum/actions/runs/47401745718) (`conclusion: success`)
- **Jobs Verified:**
  - `backend-and-web`: `completed` / `success`
  - `mysql-concurrency`: `completed` / `success`
  - `mobile`: `completed` / `success`
