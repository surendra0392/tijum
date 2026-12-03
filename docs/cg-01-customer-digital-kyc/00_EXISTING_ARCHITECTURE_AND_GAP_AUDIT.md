# 00 — Existing Architecture & Implementation Gap Audit (CG-01)

## 1. Purpose & Scope
This document records the pre-implementation audit of the TIJUM repository (`d:\Herd\tijum`) prior to implementing **CG-01: Customer Digital KYC, Identity Verification & Trust Management**.

## 2. Verified Technology Stack (Inspected Against Repo)
| Component | Verified Version / Driver | Evidence Source |
|---|---|---|
| Backend Framework | Laravel 13 (`^13.17`) on PHP 8.4 (`^8.4`) | `composer.json` |
| API Auth | Laravel Sanctum (`^4.0`) + Fortify | `composer.json`, `routes/api.php` |
| Web Frontend | React 19.2, TypeScript 5.7, Inertia 3, Tailwind CSS v4, Vite (`vp build`) | `package.json` |
| Route Typegen | Laravel Wayfinder | `AGENTS.md`, `resources/js/actions`, `resources/js/routes` |
| Mobile App | React Native + Expo SDK 55 + Expo Router (`apps/mobile`) | `apps/mobile/package.json` |
| Database | MySQL 8 (production/staging) & SQLite `:memory:` (local/unit suite) | `phpunit.xml`, `phpunit.mysql.xml.dist` |
| Payments | Razorpay Standard Checkout & Razorpay Route (feature-flagged) | `config/tijum.php`, `InitiatePaymentOrder.php` |

## 3. Existing Architecture Reusable Foundations
- **Guard Isolation:** Strict 3-guard isolation between Customers (`users` / `web`), Property Owners (`owners` / `owner`), and Administrators (`admins` / `admin` with mandatory 2FA).
- **Booking & Payment Pipelines:** Centralized domain actions `CreateReservation` and `InitiatePaymentOrder`, plus canonical reservation projections in `ReservationData` (web) and `ReservationResource` (REST API V1).
- **Notifications:** `NotificationDispatcher`, `NotificationEventCatalogue`, and `NotificationTemplateRegistry` supporting `EssentialTransactional` category events across email and in-app channels.
- **Role & Permission Matrix:** `AdminRole` enum (`SuperAdmin`, `PropertyVerification`, `Operations`, `Finance`, `CustomerSupport`) enforced via `admin.role` middleware and controller authorization checks.
- **HTTP Security:** `SecurityHeaders` middleware, `NoStoreSensitiveResponses`, CSRF protection, and PWA service worker cache-exclusion prefixes (`public/sw.js`).

## 4. Pre-Implementation Gap Register

| Area | Requirement | Pre-CG-01 Status | Resolution Implemented in CG-01 |
|---|---|---|---|
| Customer Identity Schema | Separate normalized KYC, attempt, consent, webhook & audit tables | **Missing** | Added forward-only migration `2026_12_04_000100_create_customer_identity_verification_tables.php` and 5 Eloquent models |
| Provider Abstraction | Provider-independent interface + DigiLocker REST integration + non-prod sandbox | **Missing** | Added `IdentityVerificationProvider` interface, `IdentityVerificationProviderManager`, `DisabledIdentityVerificationProvider`, `DecentroDigiLockerProvider`, `SandboxTestIdentityVerificationProvider` |
| Live Decentro/DigiLocker API | Commercial onboarding, staging/prod credentials, live callback/webhook verification | **Externally Dependent** | Adapter implemented per Decentro UIStream contract (`POST /v2/kyc/workflows/uistream`); disabled cleanly by default pending merchant credentials |
| Booking & Payment Gate | Centralized backend enforcement returning HTTP 422 `CUSTOMER_KYC_REQUIRED` + Web error bag | **Missing** | Integrated `CustomerKycEligibilityService` into `CreateReservation` and `InitiatePaymentOrder` with legacy pre-enforcement reservation grace |
| Customer Web Portal | Full status, method/doc catalog, explicit consent, polling, cancel, consent withdrawal, booking return | **Missing** | Added `CustomerKycController`, `resources/js/pages/customer/kyc/index.tsx`, dashboard/profile/reservation UX wiring |
| Owner Minimized Visibility | Show verification badge + disclaimer without leaking document numbers or PII | **Missing** | Added `CustomerKycEligibilityService::ownerSummary()` into `ReservationData` and `ReservationResource` |
| Admin Oversight Console | Filterable KYC queue, evidence-backed manual approval, reject, reverification, revoke, immutable audit log | **Missing** | Added `AdminCustomerKycController`, permissions on `AdminRole`, `resources/js/pages/admin/kyc/{index,show}.tsx` |
| REST API V1 & OpenAPI | Versioned mobile KYC endpoints, profile/reservation fields, OpenAPI 3.1 contract | **Missing** | Added `Api\V1\Customer\CustomerKycController`, updated `CustomerProfileResource` & `ReservationResource`, added `docs/api/openapi-v1.yaml` |
| Mobile App (Expo SDK 55) | Customer KYC screen, deep-link callback mapping, booking/payment 422 recovery, partner badge | **Missing** | Added `apps/mobile/app/(customer)/profile/kyc.tsx`, `customerKyc.ts`, deep-link mapping, profile/booking/partner integrations |
| Biometrics / Face Match | Live selfie matching or biometric storage | **Intentionally Excluded** | Excluded per CG-01 specification and TIJUM privacy minimization requirements |
