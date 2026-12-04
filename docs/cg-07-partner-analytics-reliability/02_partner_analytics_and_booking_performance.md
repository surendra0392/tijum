# CG-07: Partner Analytics & Booking Performance Architecture

## 1. Central Service Contract (`PartnerAnalyticsService`)

All Partner Web (`App\Http\Controllers\Owner\DashboardController`) and Mobile/API v1 (`App\Http\Controllers\Api\V1\Owner\OwnerDashboardController`) analytics read through a single service:

- File: `app/Services/Analytics/PartnerAnalyticsService.php`
- Constants:
  - `BUSINESS_TIMEZONE = 'Asia/Kolkata'`
  - `SUPPORTED_RANGES = ['today', 'last_7_days', 'last_30_days', 'this_month', 'last_3_months', 'custom']`
- Primary Entrypoint:
  ```php
  public function buildDashboardAnalytics(
      Owner $owner,
      string $range = 'last_30_days',
      ?int $propertyId = null,
      ?string $customFrom = null,
      ?string $customTo = null,
  ): array
  ```

## 2. Timezone & Range Semantics (`Asia/Kolkata`)

All business reporting windows resolve in `Asia/Kolkata` (IST) and convert to UTC query boundaries (`startUtc`..`endUtc`) for database filtering against UTC timestamps:
- `today`: IST start of today to end of today
- `last_7_days`: IST today minus 6 days through end of today
- `last_30_days`: IST today minus 29 days through end of today (default)
- `this_month`: IST 1st of current month through end of today
- `last_3_months`: IST start of month 2 months ago through end of today
- `custom`: explicit `Y-m-d` `from` and `to` dates validated to prevent inverted ranges (`from > to`) or overly broad unbounded ranges.

## 3. Property Authorization & Portfolio Scoping

Before running any aggregate query:
- If `propertyId` is non-null, `resolveScopedProperties()` queries `Property::query()->where('owner_id', $owner->id)->find($propertyId)`.
- If the property does not exist or belongs to another owner, `AuthorizationException` is thrown (rendered as HTTP 403 across both Inertia Web and JSON API v1).
- All properties owned by the partner are returned separately as filter options (`id`, `name`, `code`, `city`, `is_verified`) so the Web and Mobile pickers always remain populated even when filtering down to one property.

## 4. Metrics & Reconciliation Guarantees

### 4.1 Operations Snapshot (Live Current State)
Preserves real-time operational visibility across scoped properties:
- `today_arrivals`, `scheduled_arrivals_today`, `confirmed_today_bookings`
- `today_departures`, `in_house_guests`, `active_reservations`
- `upcoming_checkins_7_days`, `fulfillment_review_required` (via `$stay->isFulfillmentReviewRequired()`), `awaiting_payment`, `confirmed_stays_total`, `room_utilization` (active occupied vs available rooms across active verified properties).

### 4.2 Booking Performance Metrics (Period Scoped)
- Counts genuine confirmed/checked-in/checked-out/completed reservations vs cancellations and no-show states within the selected IST window.
- Separates **Confirmed Booking Value (`confirmed_booking_value_minor`)** from **Settled/Payable Partner Earnings** so gross guest payments are never conflated with partner net payouts.

### 4.3 Stay Duration Mix
Classifies bookings across TIJUM's three supported stay durations (`daily`, `weekly`, `monthly`) with counts, share percentages, and minor-unit totals.

### 4.4 Zero-Filled IST Time Series Trend (`trend.points`)
Produces contiguous daily buckets across the entire selected IST range so charts never show misleading gaps on zero-booking days. Each bucket provides:
- `date` (`Y-m-d` IST) & display `label`
- `bookings_count`
- `confirmed_value_minor`

### 4.5 Weighted Customer Rating Summary & Property Breakdown
- Aggregates across scoped properties using `PropertyRatingSummary` (`published_review_count`, `average_rating`) weighted by `published_review_count` — avoiding unweighted averages of per-property averages that distort multi-property owners.
- Property breakdown array supplies per-property `bookings_count`, `confirmed_value_minor`, `estimated_net_earnings_minor`, `published_review_count`, and `average_rating`.
