# CG-07: Admin Partner Reliability & Fault Attribution

## 1. Design Principles

TIJUM's partner reliability scorecards follow strict fairness and auditability rules:
- **Property-Primary Evaluation + Weighted Owner Portfolio Rollup:** Guests book specific properties; reliability is tracked primarily at the property level (`AdminPartnerReliabilityController`, `AdminPropertyController`) and rolled up across an owner's portfolio weighted by verified stay volume.
- **Verified Honored vs. Legacy Unrecorded Stays:** Prior to CG-03 check-in tracking, historical stays lacked check-in verification timestamps (`check_in_verified_at`). `PartnerReliabilityService` explicitly separates **verified honored stays** from **legacy unrecorded stays**, excluding legacy unrecorded stays from failure/honored rate denominators instead of fabricating check-in failures or 100% scores.
- **Insufficient Data Threshold:** Verified active properties with zero evaluable stay signals display `'Insufficient data'` (`honored_rate_display = 'Insufficient data'`) rather than misleading `0.0%` or `100.0%` rates.
- **Fault Attribution Before Penalization:** Unresolved or unassessed `CustomerProtectionCase` records and relocations (`ReservationRelocation`) are surfaced separately (`Unresolved / Unverified Cases`) and do **not** increment Confirmed Partner Failures until an administrator verifies fault attribution as `partner_confirmed`.
- **Customer & Unsubstantiated Exclusions:** Cases attributed to `customer_caused`, `platform_or_payment`, `unsubstantiated`, or `mutually_resolved`, plus customer-initiated cancellations and confirmed guest no-shows, are tracked transparently as excluded non-partner events.

## 2. Fault Attribution Model (`CaseFaultAttribution`)

`App\Enums\CaseFaultAttribution` (`app/Enums/CaseFaultAttribution.php`) defines six backed string cases:
- `unassessed` — Unassessed / Under Review (default on new disputes)
- `partner_confirmed` — Confirmed Partner-Caused Failure (`isPartnerFault() === true`)
- `customer_caused` — Customer-Caused / Guest Error (`isNonPartnerFault() === true`)
- `platform_or_payment` — Platform / Payment Issue (`isNonPartnerFault() === true`)
- `unsubstantiated` — Unsubstantiated / No Partner Fault (`isNonPartnerFault() === true`)
- `mutually_resolved` — Mutually Resolved (`isNonPartnerFault() === true`)

## 3. Admin Workflows & Endpoints Enabled

1. **Dedicated Monitor (`/admin/reliability`, route `admin.reliability.index`):**
   - Roles permitted: `super_admin`, `property_verification`, `operations`, `customer_support`.
   - Top platform KPI cards (`platformTotals`): Verified Stay Honored Rate (`honored_rate_display`), Confirmed Partner Failures (with `partner_cancelled_count`), Unresolved / Unverified Cases, Partner-Caused Relocations (with `subsidy_cost_minor`).
   - Property scorecard table + Owner rollup panel with filters (`range`, `from`, `to`, `city_id`, `search`, `incidents_only`).
2. **Case Fault Attribution Assignment (`AdminCustomerCaseController` & `UpdateCaseStatus`):**
   - Admins assign/update `fault_attribution` directly on `/admin/customer-cases/{caseNumber}` (`updateStatus` / `resolve`), recording `fault_verified_by_admin_id` and `fault_verified_at` in `UpdateCaseStatus`.
3. **Property Detail Reliability Tab (`AdminPropertyController` & `admin/properties/show.tsx`):**
   - Adds a dedicated `Reliability & Incidents` tab inside single-property admin inspection views.
4. **Admin Dashboard Overview (`Admin\DashboardController` & `admin/dashboard.tsx`):**
   - Embeds the `Customer Protection & Partner Reliability` KPI card strip (`reliabilitySummary`) linking straight to `/admin/reliability` and CSV export (`AdminReportExportController`, `partner-reliability` report type).
