# CG-07: Executive Summary — Partner Analytics, Booking Performance & Reliability Management

## 1. Objective & Scope Discipline

CG-07 audited, reconciled, and enhanced TIJUM's existing Partner Analytics, Booking Performance Reporting, Financial/Settlement Visibility, and Administrative Partner Reliability Monitoring across Laravel (Backend + Inertia/React Web Portal + Versioned REST API v1) and the Expo/React Native Mobile App (`apps/mobile`).

In accordance with project governance:
- No standalone analytics SaaS, external BI warehouse, property management ERP, or parallel settlement system was introduced.
- All existing functional implementations (`PartnerSettlement`, `PartnerSettlementItem`, `ProviderTransfer`, `ProviderTransferReversal`, `PlatformRelocationSubsidy`, `CustomerProtectionCase`, `ReservationRelocation`, `PropertyRatingSummary`, `PartnerAnalytics`, `OwnerDashboardController`, `AdminCustomerCaseController`) were reused and repaired in place.
- Customer Digital KYC remains disabled in environment defaults (`CUSTOMER_KYC_ENABLED=false`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`, `CUSTOMER_KYC_PROVIDER=disabled`, `CUSTOMER_KYC_TEST_MODE=false`).

## 2. Verified Repository Baseline & CG-07 Commits

| Reference | SHA / Value | Notes |
|---|---|---|
| Remote `origin/main` Baseline (CG-04) | `1d947167f8f1dddf329e6af44c6635a3de0ef881` | Single-main-branch baseline prior to CG-07 |
| CG-07 Implementation Commit (local `main`) | `115e7158f163aa9fdf4a1ec5fdde23094a8cd174` | Code, migration, Web/Mobile UI, Wayfinder, `public/build`, tests (`250 files changed`) |
| CG-07 Documentation Commit (pushed `main` === `origin/main`) | `2b26d6e6ce51582345f153a26bf0043b4bf5564e` | Pushed cleanly via fast-forward; remote GitHub Actions CI passed ([Run #47401745718](https://github.com/surendra0392/tijum/actions/runs/47401745718)) |
| Untracked Local Benchmark Preserved | `tests/Feature/Performance/DatabaseBenchmarkTest.php` | Untouched and uncommited |
| Application Routes Verified | `657` total routes (`619` non-vendor; `204` `owner`, `233` `admin`, `66` `api/v1/owner`) | Matches cleanly between workspace and isolated clean checkout |

## 3. High-Impact Defects Remediated in CG-07

1. **Settlement Double-Counting & Unreconciled Earnings:** `OwnerDashboardController`, `Api\V1\Owner\OwnerDashboardController`, and `OwnerSettlementController` previously summed settlement commission/GST/TDS across `Cancelled`, `Failed`, and `Reversed` rows, double-counted split-room reservation bookings, ignored `ProviderTransferReversal` deductions, and left Partner Web Dashboard (`resources/js/pages/owner/dashboard.tsx`) linking to nonexistent `/owner/payouts`. All metrics now flow from `App\Services\Analytics\PartnerAnalyticsService`.
2. **Stale Property Rating Bug in Reviews:** `OwnerReviewController` previously reported answered/unanswered counts using `$totalApprovedReviews - $respondedReviews` without checking whether the response itself was `approved` vs `rejected`, and `OwnerReviewController` (API v1) omitted `published_review_count` / `average_rating` in the `summary` meta block. Both are corrected to use canonical `PropertyRatingSummary` values (`published_review_count`, `average_rating`).
3. **Owner-Wide Commission Agreement Null Crash:** `OwnerSettlementController::index()` called `$property->id` when `property_id` filter was omitted, risking null property dereference. Fixed by checking `property_id` safely.
4. **Admin & Partner PII/Note Exposure Prevention:** `OwnerFinancialController` and `OwnerSettlementController` keep internal `admin_notes` and `approved_by_admin_id` redacted on partner-facing payloads and expose masked settlement bank details (`bank_account_masked`, `bank_ifsc`) instead of full account numbers.
5. **Cross-Owner IDOR Gaps:** Explicit ownership authorization (`AuthorizationException` -> HTTP 403) enforced on `property_id` filters across `PartnerAnalyticsService`, `OwnerFrontDeskController`, `Owner\Reservations\ReservationController`, `OwnerReviewController` (Web & API v1), `OwnerSettlementController`, and `OwnerFinancialController`.
6. **Admin Fault Attribution & Fair Partner Reliability Scoring:** Added `App\Enums\CaseFaultAttribution` and migration `2026_12_04_180000_add_cg07_reliability_attribution_and_indexes.php` so verified stay fulfillment metrics separate verified honored stays, legacy unrecorded check-ins (excluded from denominator), confirmed partner cancellations/failures, unresolved/unassessed disputes, partner-caused relocations, and excluded customer-caused/confirmed no-show outcomes. Verified zero-signal active properties display an explicit `Insufficient data` state rather than `100%` or `0%`.

## 4. Acceptance Summary

- **Backend PHPUnit (SQLite):** `1,019` local tests (`981 passed`, `38 skipped` including untracked benchmark) / Clean checkout (`D:\tijum-ci-verify`): `1,018` tracked tests (`981 passed`, `37 skipped`, `11,748 assertions`).
- **MySQL 8 Concurrency (`phpunit.mysql.xml.dist --fail-on-skipped`):** `37/37` passed (`205 assertions`) in both workspace and clean checkout.
- **Static Analysis & Lint:** Laravel Pint passed; PHPStan `0` errors; Web `tsc --noEmit` `0` errors; `npx vp lint resources/js` `0` errors across `336` files; Vite build `2,724` modules.
- **Mobile (`apps/mobile`):** `tsc --noEmit` `0` errors; ESLint `0` errors (`1` pre-existing warning in `src/utils/discovery.ts`); `227/227` tests passed across `87` suites; `npx expo-doctor` `20/20` passed; `npx expo export --platform web` (`2,530` modules).
- **Interactive Browser QA (`127.0.0.1:8099`):** Partner & Admin portals verified across Desktop (`1280x800`) and Mobile (`390x844`), light/dark modes, `0` console errors, `0` horizontal page overflow.
