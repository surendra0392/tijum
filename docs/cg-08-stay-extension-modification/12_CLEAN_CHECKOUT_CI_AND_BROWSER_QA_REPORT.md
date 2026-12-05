# CG-08: Clean-Checkout CI and Interactive Browser QA Report

**Document:** `docs/cg-08-stay-extension-modification/12_CLEAN_CHECKOUT_CI_AND_BROWSER_QA_REPORT.md`
**Verified Commit on Local `main`:** `5dc9ced4d5bde64d80228479b23cb6a8c410576d`

---

## 1. Isolated Clean-Checkout CI Verification (`D:\tijum-ci-verify`)

Cloned directly from local `main` (`git clone --branch main d:\Herd\tijum D:\tijum-ci-verify`, `CI_HEAD=5dc9ced4d5bde64d80228479b23cb6a8c410576d`) and executed all three GitHub Actions CI workflows locally before removing `D:\tijum-ci-verify`:

| CI Job | Commands Executed | Outcome |
| --- | --- | --- |
| `backend-and-web` | `composer install --no-interaction --prefer-dist --no-progress`, `composer run lint:check`, `composer run types:check`, `php vendor/bin/phpunit`, `npm ci`, `php artisan wayfinder:generate --with-form --no-interaction`, `npm run types:check`, `npm run build` | **PASS** — Pint clean; PHPStan `0` errors; PHPUnit `1,037` tests (`993` passed, `44` skipped, `12,066` assertions, `168,899ms`); `vp build` succeeded cleanly in `29.28s` |
| `mysql-concurrency` | MySQL 8 `tijum_ci_test`: `php artisan migrate:fresh --force --no-interaction`, rollback `--step=1` + re-migrate, `php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped` | **PASS** — `44/44` passed, `0` skipped, `240` assertions (`78,559ms`) |
| `mobile` (`apps/mobile`) | `npm ci`, `npm run types:check`, `npm run lint`, `npm test`, `npx expo install --check`, `npx expo export --platform web` | **PASS** — TypeScript `0` errors; ESLint `0` errors (`1` pre-existing warning in `src/utils/discovery.ts:17`); `230/230` tests across `88` suites; Expo web bundle (`2,530` modules) exited `0` |

---

## 1A. Verified Remote GitHub Actions Workflow (`origin/main`)

- **Pushed Commit Verified:** `8f4ee81123e3a2930cf90e8fb58cc5ee0b07504f`
- **GitHub Actions Run:** `https://github.com/surendra0392/tijum/actions/runs/47467776680` (Run ID `47467776680`)
- **Overall Conclusion:** `completed` — **`success`**
- **Jobs:**
  - `backend-and-web`: `completed` -> **`success`** (`2026-12-05T02:28:56Z` to `2026-12-05T02:31:30Z`)
  - `mysql-concurrency`: `completed` -> **`success`** (`2026-12-05T02:28:56Z` to `2026-12-05T02:31:06Z`)
  - `mobile`: `completed` -> **`success`** (`2026-12-05T02:28:56Z` to `2026-12-05T02:29:37Z`)

---

## 2. Interactive Browser QA (`http://127.0.0.1:8099`, Isolated Scratch SQLite DB)

Executed end-to-end interactive browser QA against a clean `php artisan serve --host=127.0.0.1 --port=8099 --no-reload` process backed by an isolated scratch SQLite database seeded with realistic Customer, Partner, and Admin stays (`TIJ-QA-EXT01`, `TIJ-QA-EXT02`, `TIJ-QA-EXT03`, plus room conflict `TIJ-QA-BLOCK`). After QA verification, the server daemon and scratch DB were deleted cleanly.

### 2.1 Customer Portal (`qa.customer@tijum.test`)
- **`/login` -> `/reservations/TIJ-QA-EXT01` (Desktop `1280x800` & Mobile `390x844`):**
  - Daily (`+1 day`, `₹1,200`) and Weekly (`+7 days`, `₹7,700`) quotes enabled; Monthly (`+30 days`, `₹30,000`) visibly disabled (`Unavailable`) due to future room conflict without leaking room numbers (`101`/`102`/`103`) or conflicting guest PII in DOM or Inertia `data-page`.
  - Clicked `Pay ₹1,200 & Extend`: created `awaiting_payment` hold `EXT-20261205-YJZ12Z7D` (`POST .../extensions` HTTP `201`, `POST .../pay` HTTP `200`), rendered pending hold countdown banner (`Hold Window 14m 31s left`), then clicked `Cancel Pending Extension` to verify immediate cleanup and restoration of live quotes.
- **`/reservations/TIJ-QA-EXT02` & `/reservations/TIJ-QA-EXT02/receipt` (Light & Dark Modes):**
  - Rendered `Extended (+7 days)`, `11 stay days (+7 ext.) · Orig. 6 Dec 2026`, `EXT-QA-0201`, `Total Amount Paid ₹12,500`, and base + extension line items. Zero room numbers leaked; Dark/Light theme toggle worked cleanly with `0` console errors and `0` horizontal overflow (`1265 <= 1280`, `375 <= 390`).

### 2.2 Partner Portal (`qa.owner@tijum.test`)
- **`/owner/reservations/TIJ-QA-EXT02` & `/owner/front-desk` (`In-House (3)`):**
  - Displayed `Extended: 2026-12-13 (Orig. 2026-12-06)`, `11 stay days (+7 ext.)`, read-only `Instant Stay Extensions` (`EXT-QA-0201`, `Confirmed`, `₹7,700`) explicitly stating no partner approval is required, and **zero** Approve/Reject Extension buttons. `0` console errors, `0` horizontal overflow (`1265 <= 1280`, `375 <= 390`).

### 2.3 Admin Portal (`qa.admin@tijum.test`)
- **`/admin/login` -> `/admin/security/two-factor` -> `/admin/reservations/TIJ-QA-EXT03`:**
  - Verified mandatory TOTP enrollment guard works cleanly via real setup (`Two-Factor Authentication Activated`).
  - Verified `Stay Extensions & Reconciliation Audit` on `TIJ-QA-EXT03` renders `EXT-QA-0301` (`Payment Under Review`, `Reconciliation Required: Payment captured after hold deadline.`) while keeping original checkout `7 Dec 2026` intact across Dark/Light modes and Desktop/Mobile viewports (`0` console errors, `0` overflow).
- **`/admin/payments/5` (and Regression `/admin/payments/1`) — Defect Caught & Re-Verified:**
  - **Initial QA Finding:** `/admin/payments/5` rendered `Extension: EXT-QA-0301` and `TIJ-QA-EXT03` cleanly, but omitted the `Stay Extension` payment purpose badge in `PageHeader` and Gateway Transaction Audit rows.
  - **Fix & Re-Verification:** Updated `resources/js/pages/admin/payments/show.tsx`, rebuilt via `npm run types:check` + `npm run build`, and re-verified `/admin/payments/5` (`Captured` + `Stay Extension` header badges, `Payment Purpose: Stay Extension`, `Extension Reference: EXT-QA-0301`) and `/admin/payments/1` (`Captured` + `Initial Booking` badges) in Light & Dark modes across Desktop `1280x800` and Mobile `390x844` with `0` console errors, `0` HTTP 4xx/5xx responses, and `0` horizontal overflow.

### 2.4 Targeted Final-Acceptance Browser Re-QA (`TJM-CG08-QA01`, Isolated Scratch DB `http://127.0.0.1:8099`)
- **Defect Caught Before Push:** Initial navigation to `/admin/reservations/TJM-CG08-QA01` crashed in `StatusBadge` (`Uncaught TypeError: Cannot read properties of undefined (reading 'icon')`) because `ReservationExtensionStatus::semantic()` returns `'success'` / `'danger'` while `status-badge.tsx` lacked `'success'` / `'danger'` keys; additionally `/owner/reservations` list rows and quick-view modal showed base `duration_label` / `total_amount_minor` instead of extended duration and combined total.
- **Fixed & Re-Verified (`0` Console/Page Errors, `0` 5xx):**
  - Updated [status-badge.tsx](file:///d:/Herd/tijum/resources/js/components/shared/status-badge.tsx) (`'success'` + `'danger'` + safe fallback), [reservation-format.ts](file:///d:/Herd/tijum/resources/js/lib/reservation-format.ts), [owner/reservations/index.tsx](file:///d:/Herd/tijum/resources/js/pages/owner/reservations/index.tsx), [reservation-summary-card.tsx](file:///d:/Herd/tijum/resources/js/components/reservations/reservation-summary-card.tsx), and [admin/reservations/index.tsx](file:///d:/Herd/tijum/resources/js/pages/admin/reservations/index.tsx).
  - Re-verified `/admin/payments` (`Extension` + `Reconcile` badges), `/admin/payments/3` (`Extension Payment Under Reconciliation Review (EXT-QA-RECON1)` amber banner), `/admin/reservations/TJM-CG08-QA01` (`Confirmed` green + `Payment Under Review` warning badges + `Financial / Refund Reconciliation Review Active` banner + `₹4,500.00` combined total), and `/owner/reservations` table row + quick-view modal + detail view (`3 days (+1d ext.)`, `₹4,500.00`).
