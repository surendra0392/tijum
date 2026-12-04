# CG-04: Map, Location & Geocoding Verification

## 1. Architecture & Provider Audit

| Component | Provider / Mechanism | Cost / Key Status | Verification Result |
|---|---|---|---|
| **Location Autocomplete** | DB cities/localities + `photon.komoot.io` | Free OSM Photon (public HTTP) | Working on Web; `LocationAutocompleteService` scopes to active launch cities (`hyderabad`, `vijayawada`, `guntur`, `visakhapatnam`). Not wired in Mobile UI. |
| **Reverse Geocoding** | Google Geocoding (if key) -> OSM Nominatim -> BigDataCloud -> 80km city fallback | Google key optional (`PlatformSetting`), Nominatim & BigDataCloud free tiers | Working with remediated encrypted `PlatformSetting::get()` and success-only 24h caching. |
| **Distance Sorting** | PHP Haversine (`PropertySearchService::calculateDistanceKm`) | Internal compute | `distance_asc` / `distance_desc` work when reference coordinates exist (`lat`/`lng` or locality resolution). No radius filter (`radius_km`) exists. |
| **Web Map UI** | Custom DOM raster tiles (`search-map.tsx` via CARTO/OSM) | Free public raster tiles | **Disabled (`ENABLE_MAP_VIEW = false`)**. Missing bounds (`bbox`), clustering, scroll zoom, Web Mercator pan math, mobile panel. |
| **Mobile Map / GPS** | None (`apps/mobile/package.json` has zero map/location libs) | N/A | **0% implemented**. External Google Maps browser link on property detail only (`has_coordinates`). `app.json` has unused iOS `NSLocationWhenInUseUsageDescription`. |

## 2. Confirmed Defects & Corrections Made

1. **Encrypted Google Key Retrieval & Failure Caching (`PublicGeocodeController.php`):**
   - Replaced raw `PlatformSetting::query()->where('key', ...)->value('value')` (could return ciphertext) with `(string) (PlatformSetting::get('integrations.google_maps_api_key') ?? '')`.
   - Restricted 24h cache write (`Cache::put`) to `($result['location_available'] ?? false) === true` so transient provider outages do not poison cache for 24 hours.
2. **Inertia Global Secret Broadcast (`HandleInertiaRequests.php`):**
   - Removed unused `'googleMapsApiKey'` shared prop across public/authenticated Inertia responses.
3. **Draft Property Locality Leakage (`PropertySearchService.php`):**
   - Restricted locality fallback coordinate lookup to `status = Active`, `is_verified = true`, `booking_eligible = true` properties with escaped `LIKE` wildcards.
4. **Amendment Coordinate Null-Clearing (`ApprovePropertyApplication.php`):**
   - Switched from `??` fallback to `array_key_exists('latitude'|'longitude', $proposed)` so clearing coordinates to `null` saves cleanly.
5. **Web Silent Hyderabad Fallbacks & Over-Length Autocomplete (`location-autocomplete.tsx`, `search-panel.tsx`):**
   - Blocked silent fallback to `'hyderabad'` when `location_available === false` or unknown city text is submitted; surfaced inline error / toast and avoided caching invalid geolocation results.
   - Browser QA revealed focusing an auto-populated >200-char address fired `GET /api/v1/public/locations/autocomplete` -> HTTP `422` (`max:120`). Truncated autocomplete `q` to 120 characters client-side (`query.trim().slice(0, 120)`).

## 3. Remaining Limitations & Recommendations (Not Implemented)

- **Web Interactive Map (`ENABLE_MAP_VIEW`):** Enabling `search-map.tsx` as-is is unsafe for production due to missing bounding-box filtering (`min_lat`, `max_lat`, `min_lng`, `max_lng`), no marker clustering, broken linear vertical dragging on Mercator tiles, hardcoded `/ mo` popup rates, and `hidden lg:block` on mobile viewports. Recommend replacing custom DOM tile positioning with **Leaflet** or **MapLibre GL** backed by free **OpenFreeMap / OpenStreetMap** tiles and adding `bbox` query parameters to `PropertySearchRequest` / `PropertySearchService`.
- **Mobile Map & Autocomplete:** Requires adding `react-native-maps` (or MapLibre RN) + `expo-location` with Android manifest / iOS `app.json` review, plus wiring existing `PublicApi.autocompleteLocations` and `PublicApi.reverseGeocode` into `explore/index.tsx`.
- **City Coordinates & Spatial Indexes:** Consider adding nullable `latitude`/`longitude` columns on `cities` (replacing hardcoded `LAUNCH_CITIES` constants in 3 PHP classes) and spatial/composite indexes on `properties (status, is_verified, booking_eligible, latitude, longitude)`.
- **Paid Services:** No paid mapping provider is immediately required for basic OSM/Leaflet/MapLibre map display or Photon/Nominatim geocoding (provided tile attribution and fair-use rate limits are respected); commercial traffic guarantees or Places autocomplete later require a paid provider (Google Maps Platform / Mapbox / Radar / LocationIQ).
