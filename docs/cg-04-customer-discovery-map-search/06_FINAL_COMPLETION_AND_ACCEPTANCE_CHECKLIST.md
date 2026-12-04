# CG-04: Final Completion & Acceptance Checklist

## 1. Baseline & Local State
- **Branch Policy:** Single `main` branch preserved cleanly (zero side branches/PRs/history rewrites).
- **Remote Baseline (`origin/main`):** `3de88c10e8060fa04b73206accac2928c22c37db` (not pushed; awaiting authorization).
- **Remediated Code Commit (local `main`):** `5b7dd56564439c6a921656f8a34715d576c0ef65`
- **KYC Status:** Preserved disabled (`CUSTOMER_KYC_ENABLED=false`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`, `CUSTOMER_KYC_PROVIDER=disabled`, `CUSTOMER_KYC_TEST_MODE=false`).
- **Preserved Untracked File:** `tests/Feature/Performance/DatabaseBenchmarkTest.php` kept untouched and untracked.

## 2. Final Feature Verification Matrix (Section 26)

| Capability | Web | Mobile | Backend | Tested | Final status |
|---|---|---|---|---|---|
| Property search | Yes | Yes | Yes | PHPUnit + Mobile + Browser QA | Completed |
| City search | Yes | Yes | Yes | PHPUnit + Mobile + Browser QA | Completed |
| Locality search | Yes | Partial (keyword as `locality`) | Yes | PHPUnit + Browser QA | Completed (Mobile lacks autocomplete UI) |
| Search filters | Yes (incl. `food_meals`, `amenities`) | Partial (missing `amenities`, `min_rating`, `early_check_in`, sort) | Yes | PHPUnit + Mobile + Browser QA | Partially completed (Mobile filter parity gaps) |
| Stay duration pricing | Yes (genuine daily/weekly/monthly) | Yes (Monthly->Weekly->Daily fallback, booking duration switch) | Yes | PHPUnit + Mobile + Browser QA | Completed |
| Availability filtering | Yes | Yes | Yes | PHPUnit + Browser QA | Completed |
| Property coordinates | Yes (detail pin + missing notice) | Yes (detail pin link + missing notice) | Yes (`latitude`/`longitude`, `resolvedCoordinates`) | PHPUnit + Browser QA | Completed |
| Interactive map | Disabled (`ENABLE_MAP_VIEW=false`) | Not implemented (`0%`) | Coords only (no `bbox`/radius filter) | Inspected + Browser QA confirmed disabled | Not active / Partially completed |
| Property map markers | Implemented inside disabled `search-map.tsx` only | Not implemented (`0%`) | Coordinates returned in payload | Inspected (flagged off) | Disabled / Not verified live |
| Price markers | Implemented inside disabled `search-map.tsx` (hardcodes `/ mo`) | Not implemented (`0%`) | Price fields returned in payload | Inspected (flagged off) | Disabled / Not verified live |
| Map and list synchronization | Hover state in disabled `search/index.tsx` only; no viewport/bbox sync | Not implemented (`0%`) | No `bbox` query support | Inspected (flagged off) | Disabled / Incomplete |
| Location autocomplete | Yes (DB + Komoot Photon OSM) | Defined in `PublicApi`, unused in UI | Yes (`PublicLocationController`) | PHPUnit + Browser QA | Web complete / Mobile missing UI |
| Landmark search | Partial (via Photon OSM & substring) | Not exposed separately | Partial (`LocationAutocompleteService`) | Browser QA (Madhapur) | Partially completed |
| Nearby search | Partial (GPS reverse geocode -> city/coords, no radius filter) | `reverseGeocode` unused in UI | Distance computation without `radius_km` filter | PHPUnit | Partially completed |
| Distance sorting | Yes (`distance_asc`/`distance_desc` when coords/locality present) | Missing sort UI (`PublicPropertyController` supports) | Yes (PHP Haversine) | PHPUnit + Browser QA (`400 m away`) | Web & Backend complete / Mobile missing UI |
| Wishlist | Yes (optimistic + HTTP rollback) | Yes (paginated `per_page=50`, `meta.total`) | Yes (eligible properties gated) | PHPUnit (`Cg04` + `Wishlist`) + Mobile tests | Completed |
| Direct booking navigation | Yes (`/properties/{slug}/reserve`) | Yes (`bookings/create`, `"Reserve & Pay"`) | Yes (Instant booking + MySQL locks) | PHPUnit + MySQL concurrency + Browser QA | Completed |

## 3. Acceptance Recommendation & Pre-CG-07 Decision
- **Final Classification:** **C. Partially completed**
- **Mandatory Next Step Options Before CG-07 (if Full Map Search Is Required for Release):**
  1. **Cost-Zero OSM Option (Recommended first step):** Replace custom DOM tile `search-map.tsx` with `leaflet` + OSM/CARTO tiles on Web and wire `bbox` (`min_lat`, `max_lat`, `min_lng`, `max_lng`) in `PropertySearchRequest`/`PropertySearchService`/`PublicPropertyController`; on Mobile, add `react-native-maps` (or MapLibre RN) + `expo-location`, wire existing `PublicApi.autocompleteLocations` / `reverseGeocode` + sort/amenities/rating filters in `explore/index.tsx`.
  2. **Commercial Provider Option:** Add Mapbox / Google Maps Platform SDK only if commercial SLA, high-volume Places Autocomplete, or Turn-by-Turn vectors justify recurring billing.
  3. **Proceeding to CG-07 Immediately:** Safe ONLY if interactive map view, Mobile autocomplete/GPS/sort/amenities parity, and Recently Viewed stays are explicitly deferred post-CG-07 by project owner sign-off.
