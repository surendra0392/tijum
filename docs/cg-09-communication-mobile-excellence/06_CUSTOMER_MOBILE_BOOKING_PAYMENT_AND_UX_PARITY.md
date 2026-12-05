# CG-09 — Customer Mobile Booking, Payment Recovery & UX Parity

## 1. Booking Creation Reliability (`apps/mobile/app/(customer)/bookings/create.tsx`)
- Replaced UTC `toISOString().split('T')[0]` default check-in date with explicit `Asia/Kolkata` (`en-CA`) IST tomorrow date calculation.
- Stopped rotating `submissionToken` inside transient catch blocks so retrying a timed-out booking creation preserves server idempotency instead of risking duplicate holds.

## 2. Gateway Reconciliation & Payment Continuation Recovery
- Backend `RecordCapturedPayment::reconcilePendingOrderFromGateway(ReservationPayment $payment)` queries Razorpay order payments safely (with graceful fallback when gateway credentials are unconfigured or stubbed) during client status polling in `CustomerPaymentController::status()` and `CustomerStayExtensionController::paymentStatus()`.
- Mobile `CustomerApi.initiatePayment` attaches deterministic `Idempotency-Key: book_pay_${reference}` matching `initiateExtensionPayment`.
- `RazorpayPaymentService.openCheckout()` honors optional backend `payload.theme?.color` and `payload.notes` metadata.
- `apps/mobile/app/(customer)/bookings/[reference].tsx` persists a lightweight `ACTIVE_PAYMENT_CONTINUATION_KEY` (`{ bookingReference, extensionReference, orderId, startedAt }`, auto-expiring at 30m) before opening native Razorpay checkout, clears it upon verified completion or explicit user cancellation, and reconciles terminal states (`is_confirmed`, `requires_reconciliation`, `confirmed`, `expired`, `failed`, `cancelled`) across cold start and `AppState` resume.
- Added `cancelInFlightRef` lock in `handleCancelBooking` to prevent duplicate cancellation submits.

## 3. Accessibility, Rendering Performance & Self-Service Deletion
- Upgraded review modal star selector (`renderStarSelector`) to 44x44pt minimum tap targets with explicit `Rate X out of 5 stars` accessibility labels; ensured filter chips and action chips meet 44pt height.
- Wrapped `PropertyCard` (`apps/mobile/src/components/PropertyCard.tsx`) in `React.memo`.
- Cleaned up clipboard toast timeout via `componentWillUnmount` in `ErrorBoundary.tsx`.
- Resolved `apps/mobile/src/utils/discovery.ts:17` TypeScript ESLint warning (`Array<...>` -> `{...}[]`).
- Added self-service password-confirmed account deletion modal action (`CustomerApi.deleteAccount(password)`) in `apps/mobile/app/(customer)/profile/index.tsx` backed by `DELETE /api/v1/customer/account`.
