# CG-07: Final Acceptance & Feature Verification Matrix

## 1. Feature Verification Matrix (21 Core Capabilities)

| # | Capability | Web | Mobile | Backend | Tested | Final Status |
|---|---|---|---|---|---|---|
| 1 | Partner dashboard date-range filtering (`Asia/Kolkata`) | Yes (`owner/dashboard.tsx`) | Yes (`app/(partner)/dashboard.tsx`) | Yes (`PartnerAnalyticsService`) | PHPUnit + Mobile + Browser QA | Completed |
| 2 | Partner portfolio vs single-property scoping | Yes (property selector + `property_id`) | Yes (`selectedPropertyId`) | Yes (`PartnerAnalyticsService`) | PHPUnit + Mobile + Browser QA | Completed |
| 3 | Cross-owner `property_id` IDOR block (HTTP 403) | Yes (`Owner\*Controller`) | Yes (`OwnerApi` receives 403) | Yes (`AuthorizationException` -> 403 across 6 controllers) | PHPUnit (`Cg07PartnerAnalyticsAndSettlementsTest`) | Completed |
| 4 | Partner operational snapshot (arrivals, in-house, departures, review required) | Yes | Yes | Yes (`PartnerAnalyticsService::operations`) | PHPUnit + Browser QA | Completed |
| 5 | Booking performance KPIs & confirmed booking value separation | Yes | Yes | Yes (`PartnerAnalyticsService::booking_metrics`) | PHPUnit + Mobile + Browser QA | Completed |
| 6 | Zero-filled IST booking & revenue time-series trend | Yes (`BookingTrendChart` SVG) | Yes (`Booking & Revenue Trend` bars) | Yes (`trend.points`) | PHPUnit + Mobile + Browser QA | Completed |
| 7 | Stay duration mix (`daily`, `weekly`, `monthly`) | Yes | Yes | Yes (`duration_mix`) | PHPUnit + Mobile + Browser QA | Completed |
| 8 | Weighted customer rating summary & property breakdown | Yes | Yes | Yes (`PropertyRatingSummary`) | PHPUnit + Mobile + Browser QA | Completed |
| 9 | Authoritative settlement buckets (`draft`, `pending_approval`, `approved`, `transfer_pending`, `on_hold`, `settled`/`partially_settled`) | Yes | Yes (`settlements/index.tsx`) | Yes (`PartnerAnalyticsService` + `OwnerFinancialController`) | PHPUnit + Mobile + Browser QA | Completed |
| 10 | Split-room unique reservation count & reversal netting (`ProviderTransferReversal`) | Yes | Yes | Yes (`PartnerAnalyticsService`) | PHPUnit (`Cg07PartnerAnalyticsAndSettlementsTest`) | Completed |
| 11 | Partner payout route link fix (`/owner/payouts` -> `/owner/settlements`) | Yes (`owner/dashboard.tsx`) | Yes (links `/settlements`) | Yes (`routes/owner.php`) | Browser QA | Completed |
| 12 | Statement GST/TDS actuals, `refund_deduction_minor`, CSV adjustments & `whitespace-nowrap` | Yes (`show.tsx`, `statement.tsx`) | Yes (`[reference].tsx`) | Yes (`OwnerSettlementController`) | PHPUnit + Browser QA | Completed |
| 13 | Bank destination masking & admin notes redaction | Yes | Yes (`bank_account_masked`, `bank_ifsc`) | Yes (`OwnerSettlementController`, `OwnerFinancialController`) | PHPUnit + Mobile + Browser QA | Completed |
| 14 | Review unanswered count fix (`approved` responses only) | Yes | Yes (`OwnerApi.getReviews`) | Yes (`Owner\OwnerReviewController`, `Api\V1\Owner\OwnerReviewController`) | PHPUnit (`Cg07PartnerAnalyticsAndSettlementsTest`) | Completed |
| 15 | Mobile Reservations horizontal stage tabs & Financial Profile `active`/edit-lock/Composition Scheme | N/A | Yes (`reservations/index.tsx`, `financial-profile/index.tsx`) | Existing API endpoints | Mobile (`cg07PartnerAnalyticsParity.test.ts`, `tsc`, `eslint`) | Completed |
| 16 | Admin fault attribution enum & DB migration | Yes (`admin/cases/show.tsx`) | N/A | Yes (`CaseFaultAttribution`, migration `2026_12_04_180000`) | PHPUnit + MySQL 8 fresh migrate + Browser QA | Completed |
| 17 | Admin partner reliability scorecard (`/admin/reliability`) | Yes (`admin/properties/reliability.tsx`) | N/A | Yes (`AdminPartnerReliabilityController`, `PartnerReliabilityService`) | PHPUnit + Browser QA | Completed |
| 18 | Verified honored vs legacy unrecorded stay separation & `Insufficient data` threshold | Yes | N/A | Yes (`PartnerReliabilityService`) | PHPUnit (`Cg07PartnerReliabilityMonitoringTest`) + Browser QA | Completed |
| 19 | Admin Dashboard reliability strip & Property Detail `Reliability & Incidents` tab | Yes (`admin/dashboard.tsx`, `admin/properties/show.tsx`) | N/A | Yes (`Admin\DashboardController`, `AdminPropertyController`) | PHPUnit + Browser QA | Completed |
| 20 | Partner reliability CSV export | Yes (Admin Dashboard link) | N/A | Yes (`AdminReportExportController`) | PHPUnit (`Cg07PartnerReliabilityMonitoringTest`) | Completed |
| 21 | RBAC enforcement on reliability & case attribution endpoints | Yes | N/A | Yes (`routes/admin.php` role middleware + FormRequest validation) | PHPUnit (`Cg07PartnerReliabilityMonitoringTest`) | Completed |

## 2. Final Classification & Push Status

- **Final Classification:** **A. Completed (All CG-07 acceptance gates & remote CI satisfied)**
- **Branch State:** Single `main` branch pushed to `origin/main` at `2b26d6e6ce51582345f153a26bf0043b4bf5564e` (implementation commit `115e7158f163aa9fdf4a1ec5fdde23094a8cd174`), with local CI-evidence doc update committed ahead on `main`.
- **Remote CI Evidence:** Workflow Run [#47401745718](https://github.com/surendra0392/tijum/actions/runs/47401745718) — `backend-and-web`, `mysql-concurrency`, and `mobile` all passed (`success`).
- **Preserved Untracked File:** `tests/Feature/Performance/DatabaseBenchmarkTest.php` intact and excluded from git.
