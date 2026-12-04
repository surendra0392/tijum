# CG-04: Web & Mobile Feature Parity Report

| Capability | Web | Mobile | Backend / API v1 | Gap / Parity Notes |
|---|---|---|---|---|
| **Property search & keywords** | Full | Partial (`locality` param only) | Live | Mobile sends search text as `locality`; Backend matches `locality` or `name` when no `city`. |
| **City selector & landing pages** | `/search` + `/stays-in-{city}` SEO pages | City pills & modal on Explore | Live (`/cities`, `/cities/{slug}`) | Mobile lacks dedicated City Landing orientation screen. |
| **Category / Gender / AC / Meals / Budget / Sharing filters** | Full (newly added `food_meals` + `amenities` pills) | Partial (Category, City, AC, Gender, Meals, Monthly Budget, Sharing) | Live | Mobile lacks **Amenities** filter, **Min Rating** filter, **Early Check-in** filter, and **Daily/Weekly** rate switcher. |
| **Sort selector (`relevant`, `price_asc/desc`, `highest_rated`, `distance_asc/desc`, `recent`)** | Full (`Select` dropdown) | **Missing** in UI | Supported in `PublicPropertyController` | Backend supports all sort modes; Mobile `explore/index.tsx` exposes no sort control. |
| **Location autocomplete & GPS nearby search** | Live (`LocationAutocomplete` + browser geolocation) | **Unused API methods** (`PublicApi.autocompleteLocations` / `reverseGeocode`) | Live | Mobile `api/public.ts` defines both endpoints, `types.ts` aligned (`LocationPrediction`), but no UI invokes them. |
| **Property map coordinates & external Maps pin** | Detail pin + external Google Maps link + graceful notice | Detail external Google Maps link (guarded `.catch`) + graceful notice | Live (`resolvedCoordinates()`) | Consistent behavior after CG-04 fixes. |
| **Interactive map view & price pins** | **Disabled** (`ENABLE_MAP_VIEW = false`) | **Not implemented (0%)** | Returns `latitude`/`longitude` only; no `bbox`/radius filter | Both channels currently operate in list/card discovery mode. |
| **Wishlist** | Header drawer + toggle (`localStorage` + server sync + rollback) | Wishlist tab + Explore heart + Profile total count (`meta.total`) | Live (web + API v1, gated on eligible properties) | Mobile wishlist now paginates (`per_page=50`) and supports daily/weekly price fallbacks. |
| **Stay duration pricing** | Daily / Weekly / Monthly (blocked cleanly on All Cities) | Explore cards show Monthly -> Weekly -> Daily (>0); Booking screen switches durations | Live | Eliminated Mobile `₹0 / month` and Web `/30` or `*30` synthetic math. |
| **Direct instant booking handoff** | Detail -> `/properties/{slug}/reserve` | Detail (`Book Stay`) -> `bookings/create` (`Reserve & Pay`) | Live | Updated Mobile CTA from `Request Reservation` -> `Reserve & Pay`. |
| **Compare drawer** | Live (`compare-drawer.tsx`) | **Missing** | N/A | Web-only UX helper. |
| **Recently viewed properties** | **Missing (0%)** | **Missing (0%)** | **Missing (0%)** | Not implemented on any platform. |
