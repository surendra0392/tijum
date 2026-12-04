# CG-04: Search Filters & Availability Verification

## 1. Search Filters Parity & Execution Analysis

### Web Discovery (`GET /search`)
- **Form Request & Validation:** `app/Http/Requests/Public/PropertySearchRequest.php` enforces launch-city membership, `date_format:Y-m-d` >= today IST (`Asia/Kolkata`), `duration_type` in `['daily', 'weekly', 'monthly']`, `duration_count <= 30`, `guests <= 20`, valid price bounds, and array limits (`max:20` amenities).
- **Filter Pipeline:** `app/Services/PropertySearchService.php`, `app/Services/PropertySearchEligibility.php`, `app/Services/PropertySearchCustomerData.php`.
  - Enforces verified, active, booking-eligible, food-inclusive properties with active verified owners, active cities/categories, non-blocked property/room-type/room ranges, and live inventory capacity via `ReservationAvailabilityService::stayCapacity()`.
- **Confirmed Defects Fixed:**
  1. `PropertySearchCustomerData::approvedPropertyImages()` & `PropertyPublicData::buildGallery()`: Chained `->sortByDesc('is_cover')->sortBy('sort_order')` let `sort_order` overwrite `is_cover`. Replaced with multi-key `->sortBy([['is_cover', 'desc'], ['sort_order', 'asc']])`.
  2. `PropertySearchCustomerData::qualifyingRoomTypes()`: Repeated `Amenity::query()->whereIn(...)` per property fixed with request-lifetime memoization (`$amenityScopeCache`).
  3. `CityLandingPageController`: Removed `$minMonthly / 30` and `$minWeekly / 7` synthetic daily division (`daily_price_paise` is now `null` if unconfigured).
  4. `resources/js/pages/public/search/index.tsx`: Wired `food_meals` (`Breakfast`, `Lunch`, `Dinner`) and `amenities` pills, cleared `locality`/meals/amenities in `clearFilters()`, disabled `Daily`/`Weekly`/`Monthly` Rate Basis buttons when no city is selected (preventing HTTP 422), and deduplicated `min_price`/`max_price` DOM IDs (`_desktop` vs `_mobile`).
  5. `resources/js/pages/public/cities/show.tsx` & `properties/show.tsx`: Replaced UTC `toISOString()` with IST `todayIstIso()`, removed `* 7` / `* 30` synthetic multiplication, and excluded unconfigured/0 rates from `maxPrice`.

### API v1 & Mobile Discovery (`GET /api/v1/public/properties`)
- **Confirmed Defects Fixed:**
  1. `PublicPropertyController::index()`: Mapped `sharing_capacity=1` to include `accommodation_mode = 'private'` (previously queried `sharing_capacity IN (1)`, returning zero private rooms whose `sharing_capacity` is `null`).
  2. `PublicPropertyController::index()` & `PropertyDetailResource`: Added room-type-level amenity matching (`currentAmenityAssignments` on active `roomTypes`) plus `is_active` and `is_customer_visible` checks on `Amenity`.
  3. Capped `guests`/`quantity` (`min(max(1, ...), 20)`) and escaped `LIKE` wildcards (`\`, `%`, `_`).
  4. Mobile `PropertyCard.tsx` & `wishlist/index.tsx`: Shared `resolveStartingPrice()` checks `starting_price_monthly_paise -> starting_price_weekly_paise -> starting_price_daily_paise` (> 0 only), preventing `₹0 / month` for daily/weekly-only properties.
  5. Mobile `explore/index.tsx`: Added `validateStayDates()` pre-submit check and unified `Reset All` without duplicate fetches.
- **Documented Difference (Preserved Test Contract):** `PublicPropertyController::index()`/`show()` does not filter `food_provided = true`, whereas Web `PropertySearchEligibility` requires food-inclusive properties. Preserved intentionally to satisfy `PublicMarketplaceApiTest::test_public_properties_returns_expected_structure_even_without_food_provided`.

## 2. Direct Instant-Booking Integration Verification
- **Reservation Lifecycle:** `ReservationStatus` contains only `AwaitingPayment`, `Confirmed`, `Cancelled`, `Expired`. `CreateReservation` re-validates live quotes and availability under MySQL InnoDB locks (`MySqlInstantBookingConcurrencyTest`) and Razorpay verification confirms automatically without owner pre-approval.
- **Copy Cleanups Applied:** Updated legacy `"before requesting a reservation"` (`cities/show.tsx:592`) -> `"before completing your booking"`, and Mobile `bookings/create.tsx` CTA `"Request Reservation"` -> `"Reserve & Pay"`.

## 3. Classification
- **Search, Filters, Availability, Stay Duration Pricing, Direct Booking Navigation:** **Verified & Completed (after defect remediation)**.
