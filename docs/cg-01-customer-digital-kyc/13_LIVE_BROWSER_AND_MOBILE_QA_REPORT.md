# 13 — Live Browser & Mobile QA Report (CG-01R)

## 1. Live Headless Chrome QA Environment
- **Browser Engine:** Local Google Chrome (`--headless=new`) driven via Chrome DevTools Protocol (`qa_kyc_browser.mjs`) against an isolated local Laravel server (`http://127.0.0.1:8097`) backed by an isolated scratch SQLite database with sandbox KYC flags enabled (`CUSTOMER_KYC_ENABLED=true`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=true`, `CUSTOMER_KYC_PROVIDER=sandbox`, `CUSTOMER_KYC_TEST_MODE=true`).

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
| Admin | `/admin/customer-kyc/KYC-2026-F3A0WRI5` | Desktop 1440px Light | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Admin | `/admin/customer-kyc/KYC-2026-F3A0WRI5` | Desktop 1440px Dark | 0 | 0 | None (`overflowPx: -15`) | PASS |
| Admin | `/admin/customer-kyc` | Mobile 390px Light | 0 | 0 | None (`overflowPx: 0`) | PASS |
| Admin | `/admin/customer-kyc/KYC-2026-F3A0WRI5` | Mobile 390px Light | 0 | 0 | None (`overflowPx: 0`) | PASS |

## 3. End-to-End Interactive Chrome Flows (4 / 4 Passed)
1. **`unverified_reserve_gate_visible`:** Confirmed unverified customer visiting `/properties/sunrise-kyc-residency/reserve` immediately sees `'Identity verification is required'` and `'Verify Identity'` action (`ok: true`).
2. **`customer_kyc_ui_session_and_signed_callback`:** Customer accepted `#kyc-consent-checkbox` on `/customer/kyc?return_url=...`, initiated sandbox attempt `KYCA-20261203-1HZA5Z8KFN`, completed signed callback verification, returned automatically to `/properties/sunrise-kyc-residency/reserve`, and `/customer/kyc` rendered `Verified`, UIDAI mask `XXXX-XXXX-9999`, Appeal link (`/support/tickets?category=kyc_verification_appeal`), and Privacy Grievance link (`/grievance-redressal`) (`ok: true`).
3. **`kyc_appeal_support_ticket_prefill`:** Navigating to `/support/tickets?category=kyc_verification_appeal&subject=Identity+Verification+Appeal` renders the `Identity Verification Appeal` option and pre-populates the subject cleanly (`hasCategoryOption: true`, `hasSubjectPrefill: true`, `ok: true`).
4. **`owner_minimized_kyc_badge_no_pii`:** Owner reservation `/owner/reservations/QA-KYC-1001` rendered `Primary Guest Identity Verified` and accompanying-guest ID disclaimer while keeping `9999` absent from owner DOM (`leakedMaskedId: false`, `ok: true`).

## 4. Mobile App (`apps/mobile`) QA & Tooling Checks
- Verified in `apps/mobile` after final CG-01R edits (`profile/kyc.tsx` appeal card + `session_expired` recovery + `customerKyc.test.ts`):
  - `npm run lint` — **PASSED** (0 errors)
  - `npx tsc --noEmit` — **PASSED** (0 errors)
  - `npm test` — **PASSED** (**216/216 passing across 85 suites**, including `apps/mobile/__tests__/customerKyc.test.ts`)
  - `npx expo install --check` — **PASSED**
  - `npx expo-doctor` — **PASSED** (20/20 checks passed)
- Native device round-trip execution via EAS custom dev client (`Linking.openURL` -> browser tab -> `tijum://kyc/callback` or App Links) remains externally dependent outside local workspace.
