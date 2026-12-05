# CG-08: API, Web, and Mobile UX Parity

**Document:** `docs/cg-08-stay-extension-modification/09_API_WEB_AND_MOBILE_UX_PARITY.md`

---

## 1. Customer, Partner, and Admin Web Routes & Controllers

### Web Customer Endpoints (`routes/web.php`, auth + verified customer guard)
| HTTP | URI | Route Name | Action |
| --- | --- | --- | --- |
| `GET` | `/reservations/{reservation}/extensions/options` | `reservations.extensions.options` (`throttle:60,1`) | `StayExtensionController@options` |
| `POST` | `/reservations/{reservation}/extensions` | `reservations.extensions.store` | `StayExtensionController@store` |
| `POST` | `/reservations/{reservation}/extensions/{extension}/pay` | `reservations.extensions.pay` | `StayExtensionController@initiatePayment` |
| `POST` | `/reservations/{reservation}/extensions/{extension}/verify-payment` | `reservations.extensions.verifyPayment` | `StayExtensionController@verifyPayment` |
| `POST` | `/reservations/{reservation}/extensions/{extension}/cancel` | `reservations.extensions.cancel` | `StayExtensionController@cancel` |

### Mobile / API v1 Endpoints (`routes/api.php`, Sanctum `role:customer` ability)
| HTTP | URI | Route Name | Action |
| --- | --- | --- | --- |
| `GET` | `/api/v1/customer/reservations/{reference}/extensions/options` | `api.v1.customer.reservations.extensions.options` | `CustomerStayExtensionController@options` |
| `POST` | `/api/v1/customer/reservations/{reference}/extensions` | `api.v1.customer.reservations.extensions.store` | `CustomerStayExtensionController@store` |
| `POST` | `/api/v1/customer/reservations/{reference}/extensions/{extensionReference}/payment/initiate` | `api.v1.customer.reservations.extensions.payment.initiate` | `CustomerStayExtensionController@initiatePayment` |
| `POST` | `/api/v1/customer/reservations/{reference}/extensions/{extensionReference}/payment/verify` | `api.v1.customer.reservations.extensions.payment.verify` | `CustomerStayExtensionController@verifyPayment` |
| `GET` | `/api/v1/customer/reservations/{reference}/extensions/{extensionReference}/payment/status` | `api.v1.customer.reservations.extensions.payment.status` | `CustomerStayExtensionController@paymentStatus` |
| `POST` | `/api/v1/customer/reservations/{reference}/extensions/{extensionReference}/cancel` | `api.v1.customer.reservations.extensions.cancel` | `CustomerStayExtensionController@cancel` |

OpenAPI & Reference documentation updated in `docs/api/openapi-v1.yaml`, `docs/api/TIJUM_API_REFERENCE.md`, and `docs/api/TIJUM_API_ROUTE_INVENTORY.md`. Wayfinder TypeScript client bindings regenerated (`resources/js/routes/reservations/extensions/index.ts`).

---

## 2. Unified Serialization Contract (`ReservationData` & `ReservationResource`)

Both Web Inertia props (`ReservationData`) and API v1 payloads (`ReservationResource`) expose consistent fields:
- `original_checkout_date` (immutable baseline `reservations.checkout_date`)
- `effective_checkout_date` (updated monotonic date or baseline)
- `checkout_date` / `check_out_date` (aligned to `effectiveCheckoutDate()`)
- `is_extended`, `confirmed_extension_days`, `confirmed_extensions_count`, `effective_total_stay_days`
- `extended_total_amount_minor` / `_paise`, `combined_total_amount_minor` / `_paise`
- `extensions` (serialized chronological extension list including `allocated_room_snapshot` **excluded** for customer audiences)
- `payments` (purpose-tagged initial + extension transactions)
- `extension_eligibility` & `can_extend`

---

## 3. Web Frontend Components & Views (`resources/js/`)

- **Customer UI:**
  - `resources/js/components/reservations/stay-extension-panel.tsx`: Live Daily/Weekly/Monthly package cards, availability/block reasons, food-inclusion change disclosure, active pending hold countdown banner, Razorpay modal trigger, and explicit hold cancellation button.
  - `resources/js/pages/reservations/show.tsx` & `reservation-detail-grid.tsx`: Shows `Extended (+Nd)` badges, original vs. effective checkout, combined paid amount, and confirmed extension history.
  - `resources/js/pages/reservations/receipt.tsx`: Displays base stay charges, itemized confirmed stay extensions, and combined total paid.
- **Partner UI (Strict Read-Only Continuity):**
  - `resources/js/pages/owner/reservations/index.tsx`, `show.tsx`, and `owner/front-desk/index.tsx`: Shows original vs. effective checkout (`Orig. ...`), `Extended (+Nd)` badges, combined reservation total (`base + confirmed extensions`), effective stay duration (`N days (+Kd ext.)`) across list rows/cards/quick-view modals, and read-only `Instant Stay Extensions` section explicitly noting no partner approval is required (`0` approve/reject extension controls).
- **Admin UI:**
  - `resources/js/pages/admin/reservations/index.tsx` & `show.tsx`: Renders `StatusBadge` `'success'`/`'danger'` semantics cleanly, `Stay Extensions & Reconciliation Audit` highlighting `Requires Reconciliation` / `Payment Under Review` rows, Financial/Refund Review alert banner, and combined reservation revenue across index/detail views.
  - `resources/js/pages/admin/payments/index.tsx` & `show.tsx`: Renders `Stay Extension` / `Initial Booking` purpose badges, amber `Reconcile` badge + `Extension Payment Under Reconciliation Review` banner with extension reference/reason, and auto-linked refund workflow.

---

## 4. Mobile App Parity (`apps/mobile/`)

- **Types & API Client:** `apps/mobile/src/api/types.ts`, `apps/mobile/src/api/customer.ts`, `apps/mobile/src/utils/reservationState.ts` (`shouldDisableCustomerExtension`, Ist formatting, package state).
- **Customer Booking Detail & List (`apps/mobile/app/(customer)/bookings/[reference].tsx`, `index.tsx`):** Extend Stay CTA, live packages modal with unavailable feedback, in-flight duplicate-tap/cancel locks (`useRef`), Razorpay native SDK checkout + verify, `AppState` foreground resume polling (`paymentStatus`), pending hold resume/cancel, confirmed extension timeline, and combined stay totals/effective duration on customer booking list cards.
- **Partner Reservation Detail & List (`apps/mobile/app/(partner)/reservations/[reference].tsx`, `index.tsx`):** Shows extended status pill, original vs. effective checkout dates, and read-only extension breakdown with zero approval buttons.
- **Automated Parity Tests:** `apps/mobile/__tests__/cg08StayExtensionParity.test.ts` verified alongside full suite (`230/230` tests across `88` suites).
