# CG-04: Existing Implementation & Gap Audit

- **Audit Baseline Commit (`origin/main`):** `3de88c10e8060fa04b73206accac2928c22c37db`
- **Remediated Candidate Commit (local `main`):** `5b7dd56564439c6a921656f8a34715d576c0ef65`
- **Acceptance Classification:** **C. Partially completed** (Core text/city/filter discovery, direct instant-booking navigation, geocoding fallback, and wishlists work cleanly with confirmed defects remediated; interactive map view remains feature-flagged off on Web, unimplemented on Mobile, and Mobile lacks autocomplete/GPS/sort/amenities parity.)

## 1. Historical Development Phase Lineage

Evidence from `docs/accommodation-category-consolidation/13_AUTH_OVERHAUL_SEARCH_MAP_AND_UX_FEATURES.md`, `14_CUSTOMER_PARTNER_AUTH_SEARCH_MAP_AUDIT_REPORT.md`, migrations, and active controllers shows TIJUM's discovery stack was built across earlier pre-launch mandates:
- **Search Engine & Direct Instant Booking:** `PropertySearchService`, `PropertySearchEligibility`, `PropertySearchCustomerData`, `ReservationQuoteService`, `ReservationAvailabilityService` (InnoDB locked creation & Razorpay capture confirmation — legacy owner-approval reservation flows removed).
- **Web Discovery, City Landing & Feature-Flagged Map:** `SearchPageController` / `PropertySearchController`, `CityLandingPageController`, `resources/js/pages/public/search/index.tsx`, `resources/js/pages/public/cities/show.tsx`, `resources/js/components/public/search-map.tsx` (added with `ENABLE_MAP_VIEW = false`), `location-autocomplete.tsx`, `search-panel.tsx`.
- **REST API v1 & Mobile Discovery:** `PublicPropertyController`, `PublicLocationController`, `PublicGeocodeController`, `CustomerWishlistController`, `apps/mobile/app/(customer)/explore/index.tsx`, `explore/property/[slug].tsx`, `wishlist/index.tsx`.

## 2. Capability-by-Capability Audit Summary

### 2.1 Core Search, Cities, Localities & Categories
- **Existing implementation status:** Live on Web (`GET /search`, `GET /stays-in-{city}`), API v1 (`GET /api/v1/public/properties`, `cities`, `categories`), and Mobile Explore.
- **Relevant source files:** `app/Services/PropertySearchService.php`, `app/Services/PropertySearchEligibility.php`, `app/Http/Requests/Public/PropertySearchRequest.php`, `app/Http/Controllers/Public/CityLandingPageController.php`, `app/Http/Controllers/Api/V1/Public/PublicPropertyController.php`, `resources/js/pages/public/search/index.tsx`, `resources/js/pages/public/cities/show.tsx`, `apps/mobile/app/(customer)/explore/index.tsx`.
- **Actual verification evidence:** `SearchAndDiscoveryTest` + `WishlistAndDiscoveryFeaturesTest` + `PublicMarketplaceApiTest` (`30/30` pass), `Cg04DiscoveryVerificationTest` (`9/9` pass), Interactive Browser QA on `/search` & `/stays-in-hyderabad`, Mobile unit tests (`223/223`).
- **Confirmed defects:** Synthetic daily division (`$minMonthly / 30`, `$minWeekly / 7` & `*7/*30` on Web), Web Weekly/Monthly 422 trigger on All-Cities browse, unescaped SQL `LIKE` wildcards, Mobile Explore duplicate fetches & unvalidated date inputs, Mobile `sharing_capacity=1` failing to match private rooms on API v1.
- **Corrections made:** Removed all synthetic rate math on Web & Backend; disabled Rate Basis switcher when no city is selected; escaped `LIKE` wildcards; fixed API v1 `sharing_capacity=1` private matching, room-type amenity matching, and `guests` cap; added client-side stay-date validation and unified Reset All in Mobile Explore.
- **Remaining limitations:** Radius/km range filtering and bounding-box search are absent; City Landing filters operate client-side on preloaded properties; API v1 `PublicPropertyController` intentionally allows `food_provided = false` stays (preserved for `PublicMarketplaceApiTest`).
- **External dependencies:** None.
- **Final classification:** **Completed (remediated)**.

### 2.2 Map Search, Property Coordinates & Geocoding
- **Existing implementation status:** Partial. `properties` stores decimal coordinates (`latitude`, `longitude`) with `Property::areValidCoordinates()`. Web Property Detail shows external Google Maps links (`view exact pin`) and graceful missing-coordinate notices. Interactive DOM raster tile map (`search-map.tsx`) exists on Web **behind `ENABLE_MAP_VIEW = false`** (`search/index.tsx:131`, `cities/show.tsx:108`). Mobile has **0% interactive map / GPS SDKs**.
- **Relevant source files:** `resources/js/components/public/search-map.tsx`, `resources/js/components/public/location-autocomplete.tsx`, `app/Http/Controllers/Api/V1/Public/PublicGeocodeController.php`, `app/Services/LocationAutocompleteService.php`, `app/Actions/Admin/Properties/ApprovePropertyApplication.php`, `apps/mobile/app/(customer)/explore/property/[slug].tsx`, `apps/mobile/app.json`.
- **Actual verification evidence:** Code inspection, `Cg04DiscoveryVerificationTest` (encrypted geocode key + non-caching unavailable results + coordinate null-clearing), Browser QA (confirmed `ENABLE_MAP_VIEW = false`, external Google Maps link on exact-coord property, graceful fallback on missing-coord property).
- **Confirmed defects:** Raw encrypted DB key read in `PublicGeocodeController`; 24h caching of `'unavailable'` failures; unused `googleMapsApiKey` shared to all Inertia responses; `ApprovePropertyApplication` failing to clear coordinates to `null`; Web silent Hyderabad fallback on unknown cities/out-of-coverage GPS; 226-char `q` triggering `422` in `location-autocomplete.tsx`; `search-map.tsx` lacks `bbox` filtering, clustering, scroll zoom, mobile support, and Web Mercator vertical projection.
- **Corrections made:** Fixed geocode key decryption & failure caching, removed `googleMapsApiKey` from Inertia props, fixed amendment null-clearing, removed silent Hyderabad fallbacks, truncated autocomplete `q` to 120 chars. Kept `ENABLE_MAP_VIEW = false`.
- **Remaining limitations:** Interactive map search is disabled on Web and absent on Mobile; `search-map.tsx` lacks bounding-box filtering, clustering, and Web Mercator math; `cities` table lacks stored coordinates (4 launch cities hardcoded in 3 PHP classes); `apps/mobile/app.json` retains orphaned `NSLocationWhenInUseUsageDescription`.
- **External dependencies:** Komoot Photon OSM (`photon.komoot.io`), OSM Nominatim (`nominatim.openstreetmap.org`), BigDataCloud (`api.bigdatacloud.net`), optional Google Maps Geocoding API key; CARTO/OSM raster tiles if map view is later enabled.
- **Final classification:** **Partially completed / Disabled (`ENABLE_MAP_VIEW = false`)**.

### 2.3 Missing Feature: Recently Viewed Stays
- **Existing implementation status:** **Not implemented (0%)** across Backend (`routes/`, `app/`), Web (`resources/js/`), and Mobile (`apps/mobile/`).
- **Final classification:** **Not implemented** (deferred; optional enhancement).
