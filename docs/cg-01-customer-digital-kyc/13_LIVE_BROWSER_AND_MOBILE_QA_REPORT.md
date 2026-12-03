# 13 — Live Browser & Mobile QA Report (CG-01)

## 1. Live Headless Chrome QA Environment
- **Browser Engine:** Local Google Chrome (`--headless=new`) driven via Chrome DevTools Protocol (`qa_kyc_browser.mjs`) against an isolated local Laravel server (`php -S 127.0.0.1:8097 -t public`) backed by an isolated scratch SQLite database with sandbox KYC flags enabled (`CUSTOMER_KYC_ENABLED=true`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=true`, `CUSTOMER_KYC_PROVIDER=sandbox`, `CUSTOMER_KYC_TEST_MODE=true`).
- **Pre-fix Discovery Caught by Live QA:** Initial live Chrome run surfaced that `Customer\ReservationController::create()` prepared `$kycSummary` without passing `'kyc' => $kycSummary` in the `Inertia::render('reservations/create', ...)` payload. Patched immediately in `app/Http/Controllers/Customer/ReservationController.php` and re-verified cleanly.

## 2. Live Chrome Page Inspection Results (13 / 13 Clean)

| Portal | Route | Viewport / Mode | Console/Runtime Errors | HTTP 5xx | Horizontal Overflow | Result |
|---|---|---|---|---|---|---|
| Customer | `/dashboard` | Desktop 1440px Light | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Customer | `/settings/profile` | Desktop 1440px Light | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Customer | `/customer/kyc` | Desktop 1440px Light | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Customer | `/customer/kyc` | Desktop 1440px Dark | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Customer | `/properties/sunrise-kyc-residency/reserve` | Desktop 1440px Light | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Customer | `/customer/kyc` | Mobile 390px Light | 0 | 0 | None (`overflowPx: 0`) | PASS |
| Owner | `/owner/reservations/QA-KYC-1001` | Desktop 1440px Light | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Admin | `/admin/customer-kyc` | Desktop 1440px Light | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Admin | `/admin/customer-kyc` | Desktop 1440px Dark | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Admin | `/admin/customer-kyc/KYC-2026-K4ISEQX2` | Desktop 1440px Light | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Admin | `/admin/customer-kyc/KYC-2026-K4ISEQX2` | Desktop 1440px Dark | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Admin | `/admin/customer-kyc` | Mobile 390px Light | 0 | 0 | None (`overflowPx: 0`) | PASS |
| Admin | `/admin/customer-kyc/KYC-2026-K4ISEQX2` | Mobile 390px Light | 0 | 0 | None (`overflowPx: 0`) | PASS |

## 3. End-to-End Interactive Chrome Flows (3 / 3 Passed)
1. **`unverified_reserve_gate_visible`:** Confirmed unverified customer visiting `/properties/sunrise-kyc-residency/reserve` immediately sees the `'Identity verification is required'` alert and `'Verify Identity & Return'` action link (`ok: true`).
2. **`customer_kyc_ui_session_and_signed_callback`:** Customer accepted `#kyc-consent-checkbox` on `/customer/kyc?return_url=...`, clicked `'Continue to Hosted Verification'`, initiated sandbox attempt `KYCA-20261203-TVT2AL76NA`, completed signed callback verification, returned automatically to `/properties/sunrise-kyc-residency/reserve`, and `/customer/kyc` confirmed verified badge + masked identifier `9999` (`ok: true`).
3. **`owner_minimized_kyc_badge_no_pii`:** Logged into Owner portal and inspected `/owner/reservations/QA-KYC-1001`: confirmed `Primary Guest Identity Verified` badge and accompanying-guest check-in ID disclaimer rendered cleanly while asserting masked identifier `9999` did **not** leak anywhere into owner DOM (`leakedMaskedId: false`, `ok: true`).

## 4. Mobile App (`apps/mobile`) QA & Tooling Checks
- Verified in `apps/mobile` after final edits:
  - `npm run lint` — **PASSED** (0 errors)
  - `npx tsc --noEmit` — **PASSED** (0 errors)
  - `npm test` — **PASSED** (216/216 passing across 85 suites, including `apps/mobile/__tests__/customerKyc.test.ts`)
  - `npx expo install --check` — **PASSED**
  - `npx expo-doctor` — **PASSED** (20/20 checks passed)
- Physical native device execution (Android/iOS custom dev client / EAS build for external browser redirect back to `tijum://kyc/callback`) remains pending EAS build / device test outside local Windows workspace.
