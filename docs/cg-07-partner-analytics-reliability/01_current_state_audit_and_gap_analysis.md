# CG-07: Current State Audit & Gap Analysis

## 1. Pre-CG-07 Baseline Findings

An initial parallel audit covered four system surfaces against `1d947167f8f1dddf329e6af44c6635a3de0ef881`:
1. **Partner Web Portal & Dashboard**
2. **REST API v1 & Expo Mobile App**
3. **Settlements, Tax & Ledger Accounting**
4. **Admin Partner Reliability & Protection Case Workflows**

## 2. Confirmed Gaps Matrix

| Area | Pre-CG-07 Condition | Operational / Business Risk | CG-07 Resolution |
|---|---|---|---|
| Partner Dashboard Analytics | Only operational today counts (`todayArrivals`, `todayDepartures`, `inHouseGuests`); no date-range selector, no IST time series trend, no stay-duration mix | Partners had no historical performance visibility | Built `PartnerAnalyticsService::buildDashboardAnalytics()` with IST ranges (`today`, `last_7_days`, `last_30_days`, `this_month`, `last_3_months`, `custom`), zero-filled daily trend, and duration mix |
| Broken Settlement Navigation | Partner Web Dashboard linked to `/owner/payouts` (nonexistent route) | 404 when partners navigated to payouts from dashboard | Corrected links to canonical `owner/settlements` (`/owner/settlements`) |
| Settlement Aggregation & Reversals | Aggregations included `Cancelled`, `Failed`, and `Reversed` rows; split-room items inflated reservation counts; `ProviderTransferReversal` processed deductions omitted | Overstated commission, TDS, and net payouts | Filtered aggregations strictly to authoritative settlement statuses (`draft`, `pending_approval`, `approved`, `transfer_pending`, `settled`, `partially_settled`) and netted `ProviderTransferReversal` where `status = 'processed'` |
| Settlement API v1 List Parity | `OwnerFinancialController` lacked `transfer_pending`, date filters, `property_id` scoping, and `refund_deduction_minor` exposure | Mobile/Web mismatch on payout statuses and deduction breakdowns | Added `transfer_pending`, `property_id`, `from`, `to` filters, masked bank details, and reconciled summary metrics |
| Cross-Owner Property IDOR | Several Web and API v1 endpoints accepted `property_id` query parameters without verifying `owner_id` ownership or throwing HTTP 403 | Cross-partner property count/filter leakage | Enforced strict ownership checks throwing `AuthorizationException` (HTTP 403) on foreign `property_id` |
| Review & Rating Sync | `OwnerReviewController` counted rejected owner replies as answered; Mobile/Web lacked unified `published_review_count` & `average_rating` | Misleading unanswered review badges and rating counts | Computed unanswered counts from `approved` responses only; standardized on `PropertyRatingSummary` weighted rating rollup |
| Admin Reliability & Fault Attribution | `CustomerProtectionCase` & `ReservationRelocation` lacked explicit admin-verified fault attribution; `/admin/reliability` route did not exist; legacy unrecorded check-ins skewed ratios | Fair partner reliability scoring impossible; unresolved customer complaints could falsely penalize partners | Added `CaseFaultAttribution` enum, migration `2026_12_04_180000_add_cg07_reliability_attribution_and_indexes.php`, `PartnerReliabilityService`, `/admin/reliability`, Admin Dashboard reliability card, Property Detail `Reliability & Incidents` tab, and CSV export |
| Mobile Partner Screens | Dashboard hardcoded purple `#7C3AED` accents, lacked period/property filters and trend bars; `reservations/index.tsx` overflowed stage tabs; `financial-profile/index.tsx` missed `active` status styling and Composition Scheme switch | Mobile parity gap & horizontal overflow on narrow viewports | Updated all Mobile partner screens + added `cg07PartnerAnalyticsParity.test.ts` |

## 3. Items Explicitly Excluded / Deferred

- **Scheduled Materialized Analytics Rollup Tables:** Not needed at current dataset scale; indexed queries on `reservations`, `partner_settlements`, `customer_protection_cases`, and `reservation_relocations` execute synchronously within single-request budgets and can be cached later without schema churn.
- **Automated Partner Suspension / Financial Penalty Rules:** CG-07 provides transparent admin visibility and verified attribution metrics only; automated suspensions or financial clawbacks outside explicit admin action remain unauthorized.
