# 07 — Customer Web & Mobile UX Flows (CG-01)

## 1. Web Customer Experience (`Inertia React 19`)
- **Primary KYC Page:** `GET /customer/kyc` (`resources/js/pages/customer/kyc/index.tsx`).
  - Handles all 10 `CustomerKycStatus` states with semantic `StatusBadge` styling.
  - Displays operational verification methods (`DigiLocker` when provider configured/available, plus `Alternative Manual Verification`), dynamically updating selectable document types.
  - Unchecked explicit consent disclosure naming consent version & privacy notice version (`2026.1`), privacy guarantees, alternative non-Aadhaar note, and direct links to `/privacy` and `/support/tickets`.
  - Session lifecycle controls: automatic polling while in progress, manual refresh button, cancel open session, consent withdrawal dialog (`Dialog`), recent masked attempt history, and prominent `"Continue Booking"` button returning cleanly to `returnUrl`.
- **Navigation & Awareness:**
  - Sidebar item (`Identity Verification`) in `resources/js/components/app-sidebar.tsx` and Settings sub-nav in `resources/js/layouts/settings/layout.tsx`.
  - Contextual status card in `resources/js/pages/dashboard.tsx` and `resources/js/pages/settings/profile.tsx`.
  - Reservation checkout screen (`resources/js/pages/reservations/create.tsx`) renders an actionable verification alert preserving selected dates, room type, duration, and guest count via `?return_url=...`.
  - Reservation detail screen (`resources/js/pages/reservations/show.tsx`) prompts verification before Razorpay checkout only when required and never restricts cancellation, refunds, or support cases.

## 2. Mobile App Experience (`Expo SDK 55 / React Native`)
- **KYC Screen:** `apps/mobile/app/(customer)/profile/kyc.tsx` (registered hidden tab in `apps/mobile/app/(customer)/_layout.tsx` with `AppHeader` back navigation to Profile).
  - Supports method & document selection, explicit consent toggle, manual review notes, hosted external launch via `Linking.openURL()`, automatic `AppState` foreground resume refresh, cancel session, consent withdrawal, and `"Return to Booking"` navigation using `sanitiseReturnToRoute()`.
- **Deep Link Routing:** `apps/mobile/app.json` + `apps/mobile/src/utils/deepLinkRouting.ts` map `/kyc/callback` and `/identity-verification/{provider}/callback` cleanly to `/(customer)/profile/kyc?callback=1` while discarding untrusted query outcome parameters.
- **Profile & Booking Recovery:** `apps/mobile/app/(customer)/profile/index.tsx` displays KYC status pill and navigation row; `bookings/create.tsx` and `bookings/[reference].tsx` intercept `CUSTOMER_KYC_REQUIRED` via `shouldPromptCustomerKyc()` and route cleanly to verification with `return_to` preserved.
