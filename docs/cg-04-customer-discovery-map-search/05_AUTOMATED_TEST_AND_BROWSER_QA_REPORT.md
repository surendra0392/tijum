# CG-04: Automated Test & Interactive Browser QA Report

## 1. Local Full Quality Gate Results (Post-Final Edit)

| Suite / Gate | Command | Result | Details |
|---|---|---|---|
| **Backend Style** | `composer run lint:check` (`pint --parallel --test`) | **PASS** | `passed` |
| **Backend Types** | `composer run types:check` (`phpstan analyse`) | **PASS** | `0 errors` |
| **Composer Audit** | `composer audit --no-interaction` | **PASS** | `No security vulnerability advisories found.` |
| **Targeted Discovery & API Tests** | `php vendor/bin/phpunit tests/Feature/Public/Cg04DiscoveryVerificationTest.php` + existing `SearchAndDiscoveryTest` + `WishlistAndDiscoveryFeaturesTest` + `PublicMarketplaceApiTest` | **PASS** | `Cg04DiscoveryVerificationTest`: `9/9` passed (`77` assertions); existing 3 suites: `30/30` passed (`475` assertions) |
| **Full SQLite Suite** | `php vendor/bin/phpunit` | **PASS** | `1,013` tests (`975` passed, `38` skipped: `37` MySQL-only concurrency tests + `1` untracked `DatabaseBenchmarkTest`), `11,510` assertions |
| **Isolated MySQL 8 Concurrency (`tijum_test`)** | `php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped` | **PASS** | `37/37` passed (`205` assertions, `0` skipped, `0` failed) |
| **Web Wayfinder & Types** | `php artisan wayfinder:generate --with-form --no-interaction` & `npm run types:check` | **PASS** | Exit `0` |
| **Web Lint & Build** | `npx vp lint resources/js` & `npm run build` | **PASS** | `0 warnings, 0 errors` (`334` files); `vp build` bundled `2,721` modules into `public/build` |
| **Mobile Types & Lint** | `npm --prefix apps/mobile run types:check` & `npm --prefix apps/mobile run lint` | **PASS** | Exit `0` |
| **Mobile Automated Tests** | `npm --prefix apps/mobile test` | **PASS** | `223/223` passed (`86` suites, `0` failed) |
| **Mobile Expo Checks & Export** | `npx expo install --check`, `npx expo-doctor`, `npx expo export --platform web` | **PASS** | Deps up to date; `20/20` doctor checks passed; Web bundle exported `2,530` modules |

## 2. Interactive Browser QA Results (`http://127.0.0.1:8099`, Isolated `qa-cg04.sqlite`)

Executed via `browser` subagent (`Model: flash`) against synthetic verified, missing-coordinate, date-blocked, and draft stays on Desktop (`1440x900`) and Mobile (`390x844`):

1. **All-Cities & Unknown City Guard (Desktop):** `/search` loaded (`200 OK`), excluded Draft stays, rendered Rate Basis buttons disabled until city selection (no 422), and rejected unmapped `AtlantisUnknownCity` with inline alert `"Select a supported TIJUM launch city or area from the suggestions."`.
   - *Defect caught & fixed:* Geolocation auto-populated a 226-char `location_label` (`HMT Hills...`), causing a `422` when `locations/autocomplete` received `q > 120` chars on focus. Fixed by slicing `q` to 120 chars in `location-autocomplete.tsx:182` and re-verifying Web lint/types/build before commit.
2. **City Search, Locality Refinement & Sidebar Filters (Desktop):** `/search?city=hyderabad` (`200 OK`) switched `Daily`/`Weekly`/`Monthly` cleanly, autocomplete suggested `Madhapur Hyderabad, Telangana` (`400 m away`), `Co-Living + Lunch + Dinner + Price + High-Speed WiFi` matched `Lotus Tech Residency` (`1 stay`), and `Clear all` removed `locality`, meals, category, and price filters cleanly.
3. **Unavailable / Blocked Dates & Empty State:** `check_in=2026-12-20&duration_count=2` excluded `Blocked Madhapur Stay` while retaining `Lotus Tech Residency`. Impossible `Max = 10` showed `"No available stays found in Hyderabad"` + `"Reset all filters"`.
4. **Map Toggle & City Landing (`/stays-in-hyderabad`):** Confirmed `Map` button is not rendered (`ENABLE_MAP_VIEW = false`), zero broken map tiles, and `Banjara Women PG` renders genuine `₹9,500 Per Guest · monthly` without synthetic daily division.
5. **Property Detail & Booking Handoff:** `lotus-tech-residency-qa` rendered `"View exact pin on Google Maps"` (`query=17.4485,78.3741`) with zero contact PII, and `Book now` opened `/properties/lotus-tech-residency-qa/reserve` (`200 OK`). `banjara-women-pg-qa` displayed the graceful missing-pin message.
6. **Mobile Viewport (`390x844`):** `scrollWidth <= innerWidth` (`375px <= 390px`) across search & detail pages; mobile Filters sheet applied `Lunch` filter cleanly (`final_step_33.png`).

*Session Totals:* `0` console errors, `0` uncaught runtime errors, `0` HTTP 5xx errors. Synthetic QA media filenames (`/storage/property-media/properties/qa-*.webp`) intentionally had no physical files on disk (non-code seed fixture artifact); `qa-cg04.sqlite` and PHP daemon were torn down cleanly.

## 3. Clean-Checkout Verification (`D:\tijum-ci-verify` @ `5b7dd56564439c6a921656f8a34715d576c0ef65`)

- Cloned fresh detached checkout (`BENCH_PRESENT=False` confirmed untracked `DatabaseBenchmarkTest.php` absent), installed Composer & npm lockfiles cleanly (`composer install`, `npm ci`, `npm --prefix apps/mobile ci`):
  - `wayfinder:generate` -> **PASS**
  - `composer run lint:check` & `types:check` (`phpstan` 0 errors) -> **PASS**
  - `composer audit --no-interaction` -> **PASS** (`0` advisories)
  - Web `tsc --noEmit`, `npx vp lint resources/js` (`0` warnings/errors), `vp build` (`2,721` modules) -> **PASS**
  - Mobile `tsc --noEmit`, `eslint`, `node --test` (`223/223` pass across `86` suites), `expo-doctor` (`20/20` checks pass), `expo export --platform web` -> **PASS**
  - Full SQLite PHPUnit: **`1,012` tests (`975` passed, `37` MySQL-only skipped, `11,510` assertions, exit `0`)** -> **PASS**
  - Isolated MySQL 8 `tijum_test` concurrency suite: **`37/37` passed (`205` assertions, `--fail-on-skipped`, exit `0`)** -> **PASS**
- Temporary `D:\tijum-ci-verify` deleted cleanly after verification.
