# CG-07: Partner Web & Mobile UX Parity Specification

## 1. Web Frontend Changes (`resources/js/`)

1. **Shared Accessible Chart (`resources/js/components/shared/booking-trend-chart.tsx`):**
   - Purpose-built SVG bar + trend visualization rendering `analytics.trend.points` with Tailwind CSS semantic design tokens (`--chart-1`, `--chart-2`), accessible ARIA semantics, and responsive scaling (zero third-party heavy charting dependencies added).
2. **Partner Web Dashboard (`resources/js/pages/owner/dashboard.tsx`):**
   - IST Date-Range Filter pills + custom date selection (`today`, `last_7_days`, `last_30_days`, `this_month`, `last_3_months`, `custom`) and Property Filter selector.
   - Replaces broken `/owner/payouts` navigation with `/owner/settlements`.
   - Displays operational snapshot KPIs, period booking metrics, interactive `BookingTrendChart`, stay duration mix (`daily`, `weekly`, `monthly`), financial reconciliation breakdown (gross confirmed value vs commission/GST/TDS/net settled & pending buckets), per-property breakdown table, and weighted customer rating card.
3. **Partner Settlements & Printable Statements (`resources/js/pages/owner/settlements/`):**
   - `index.tsx`: Expanded summary metrics, `transfer_pending`, `on_hold`, `failed`, date-range and `property_id` filters, masked bank destination details.
   - `show.tsx` & `statement.tsx`: Explicit `refund_deduction_minor`, adjustment rows, removed hardcoded `18%` GST and `0.1%` TDS labels, enforced `whitespace-nowrap` across both `<tbody>` and `<tfoot>` currency totals to prevent negative sign line-wrapping.
4. **Admin Portal (`resources/js/pages/admin/` & `resources/js/components/admin/`):**
   - `admin-navigation.ts`: Adds `Partner Reliability` navigation item (`/admin/reliability`).
   - `admin/properties/reliability.tsx`: Dedicated Admin Partner Reliability Scorecard with platform KPI strip, filters (`range`, `from`, `to`, `city_id`, `search`, `incidents_only`), property table (explicit `Insufficient data` badge for zero-signal verified properties), and weighted owner portfolio rollup.
   - `admin/properties/show.tsx`: Adds `Reliability & Incidents` tab inside individual property views.
   - `admin/cases/show.tsx`: Adds interactive `CaseFaultAttribution` selector and verification audit attribution display.
   - `admin/dashboard.tsx`: Adds `Customer Protection & Partner Reliability` summary strip and `partner-reliability` CSV export entry.

## 2. Mobile Partner App Parity (`apps/mobile/`)

1. **API & Types (`apps/mobile/src/api/types.ts`, `apps/mobile/src/api/owner.ts`):**
   - Added `PartnerAnalyticsData` (`trend.points`, `booking_metrics`, `duration_mix`, `financial`, `rating`), settlement `bank_account_masked` / `bank_ifsc`, and `property_id` / `range` / `status` query parameters across `OwnerApi.getDashboard`, `getReservations`, `getFinancialSummary`, and `getSettlements`.
2. **Partner Dashboard (`apps/mobile/app/(partner)/dashboard.tsx`):**
   - Removed off-palette purple `#7C3AED`; uses consistent brand palette tokens.
   - Added IST range pills (`Last 30d`, `This Month`, etc.), property filter selector, and `Booking & Revenue Trend` bar visualization from `analytics.trend.points` while preserving auth guard / empty-state behavior.
3. **Settlements (`apps/mobile/app/(partner)/settlements/index.tsx` & `[reference].tsx`):**
   - Uses `useCallback`, full error recovery UI (`Unable to Load Settlements`), `transfer_pending`, `approved`, `on_hold`, `failed` statuses, `Load Older Statements` pagination, and masked `bank_account_masked` + `bank_ifsc` payout destination details.
4. **Reservations & Financial Profile (`reservations/index.tsx`, `financial-profile/index.tsx`):**
   - Horizontal `ScrollView` stage tabs in `reservations/index.tsx` eliminating tab overflow on narrow mobile screens.
   - `'active'` verified badge variant, `isLockedForEditing` lock guard, and `Composition Scheme` GST toggle in `financial-profile/index.tsx`.
5. **Automated Parity Coverage (`apps/mobile/__tests__/cg07PartnerAnalyticsParity.test.ts`):**
   - Verifies `OwnerApi` filters/types, Partner Dashboard trend/range/property controls & palette compliance, settlement status/pagination/bank masking, horizontal reservation tabs, and financial profile edit lock + composition switch.
