# CG-03 — Partner Front Desk & Mobile Operations

## 1. Partner Web Portal

### 1.1 Dashboard (`app/Http/Controllers/Owner/DashboardController.php`, `resources/js/pages/owner/dashboard.tsx`)
- Expanded `operationsSummary` with `overdueArrivals`, `overdueDepartures`, and `noShowsCount` computed strictly in `Asia/Kolkata` and excluding no-shows from pending arrivals.
- Wired `Today's Arrivals`, `Today's Departures`, `In-House Guests`, and `Unsettled Payouts` KPI cards directly to `/owner/front-desk?tab=arrivals|departures|in_house` and `/owner/payouts`.

### 1.2 Front Desk Hub (`OwnerFrontDeskController.php`, `resources/js/pages/owner/front-desk/index.tsx`)
- Added **No-Shows** tab alongside `Arrivals`, `Departures`, `In-House`, `Upcoming`, and `Checked-Out Guests`.
- Added **"Approve Early Check-In"** (`POST /owner/front-desk/{reservation}/approve-early-check-in`) when eligible.
- Added **"Report No-Show"** modal (`POST /owner/front-desk/{reservation}/no-show`, mandatory >=10 char reason; queues TIJUM operations review while preserving physical room allocations until confirmed).
- Enhanced Check-Out modal with optional `departure_reason` (highlighted on early departure) and IST timestamps via `formatReservationDateTimeShort`.
- Displays linked support/dispute Case `#` links directly to `/owner/complaints/{case_reference}`.

### 1.3 Partner Reservations (`owner/reservations/index.tsx` & `show.tsx`)
- Added `no_show` stage pill tab in reservation directory.
- Replaced bare inline form check-in/out actions on reservation detail with explicit confirmation `<Dialog>` modals, added `Approve Early Check-In` and `Report No-Show` workflows, linked support case buttons, and immutable `fulfillment_events` history list.

## 2. Partner Mobile App (`apps/mobile/app/(partner)/`)

- `(partner)/dashboard.tsx`: Displays `Overdue Actions` and `No-Shows` tiles linking directly to `(partner)/reservations?stage=overdue|no_show`.
- `(partner)/reservations/index.tsx`: Added stage tabs `arrivals`, `in_house`, `departures`, `overdue`, `no_show`, `upcoming`, `past`, `cancelled` and fulfillment badges.
- `(partner)/reservations/[reference].tsx`:
  - Fixed room allocation gate to verify `allocatedTotalQty >= reservation.quantity`.
  - Added synchronous `actionInFlightRef` double-tap mutex + `Idempotency-Key` headers for check-in, checkout, and no-show mutations.
  - Added `Approve Early Check-In` action, `Report No-Show` modal (explicitly informing partners that rooms remain protected pending TIJUM operations review), `departure_reason` input for early checkouts, and IST formatting (`formatIstDateTime`).
