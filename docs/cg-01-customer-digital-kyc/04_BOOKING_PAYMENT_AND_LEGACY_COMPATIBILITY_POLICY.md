# 04 — Booking, Payment & Legacy Compatibility Policy (CG-01)

## 1. Centralized Backend Policy Enforcement
Frontend banners and client checks are strictly advisory UX. Authoritative enforcement executes in `App\Services\Kyc\CustomerKycEligibilityService` called directly from:
- `App\Actions\Reservations\CreateReservation::execute()` (`assertEligibleForNewReservation($user, $returnUrl)`) after idempotency checks.
- `App\Actions\Payments\InitiatePaymentOrder::execute()` (`assertEligibleForPaymentInitiation($user, $reservation)`) after ownership checks.

When both `CUSTOMER_KYC_ENABLED=true` and `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=true`, unverified attempts throw `CustomerKycRequiredException`:
- **Web (`ReservationController::store`)**: redirects back with input preserved and errors `'kyc'` + `'kyc_action_url'` containing `/customer/kyc?return_url=...` (validated relative URL preserving selected property, room type, dates, duration, and guest count).
- **Web (`CustomerPaymentController::initiate`) & REST API V1**: returns HTTP `422` JSON with `code: "CUSTOMER_KYC_REQUIRED"`, `error_code: "CUSTOMER_KYC_REQUIRED"`, `errors.kyc_status`, and `errors.action_url`.

## 2. Activity Policy Matrix Verification

| Customer Activity | Required? | Implemented Behavior |
|---|---|---|
| Browse / Search / Property Details | Not Required | Unchanged public access |
| Register / Login / Manage Profile | Not Required | Web & API registration/login work with zero KYC blockers |
| Submit New Reservation | Required (when enforced) | Enforced in `CreateReservation` |
| Initiate Payment for Post-Enforcement Reservation | Required (when enforced) | Enforced in `InitiatePaymentOrder` |
| Initiate Payment for Legacy Pre-Enforcement Reservation | Exempted via Grace | `isLegacyPreEnforcementReservation()` permits bookings with `created_at < enforcement_effective_at` |
| View / Cancel Existing Reservation | Always Permitted | Zero KYC middleware or checks on reservation show/cancel |
| Refunds / Customer Protection Cases / Relocations / Eligible Reviews | Always Permitted | Zero KYC blockers; never prevents dispute/refund rights |

## 3. Non-Blocking Start Guarantee
Starting a KYC session does **not** create a `reservations` row, hold room inventory, or initiate Razorpay checkout. Customers are returned to their reservation review screen to confirm availability and pricing before submitting.
