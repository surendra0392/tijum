# 08 — Owner Visibility & Admin Oversight (CG-01)

## 1. Strict Owner Visibility Minimization
Owners need confirmation of account verification for booking trust without gaining access to government identity documents or PII:
- **Backend Projection:** `CustomerKycEligibilityService::ownerSummary(User)` returns **only**:
  - `status` (`verified` vs pending status value)
  - `status_label` (`Primary Guest Identity Verified` / `Identity Verification Pending`)
  - `status_semantic` (`verified` / `neutral`)
  - `is_verified` (bool)
  - `verified_at` (ISO timestamp only when verified; `null` otherwise)
  - `verification_scope_note`: `"Applies only to the primary booking customer account. Accompanying guests remain subject to property check-in ID requirements."`
- **Web Integration:** `ReservationData` eager-loads `user.identityVerification` and includes `customer_kyc` inside `summary()` and `detail()`; `resources/js/components/reservations/reservation-detail-grid.tsx` displays a restrained `StatusBadge` and scope disclaimer.
- **API & Mobile Integration:** `ReservationResource` attaches `customer_kyc` strictly inside the `$isOwner` conditional block; `apps/mobile/app/(partner)/reservations/[reference].tsx` displays the verification badge and scope disclaimer via `getSafeOwnerKycSummary()`.

## 2. Controlled Admin Oversight Console
- **Routes (`routes/admin.php` under `admin.customer-kyc.*`):**
  - `GET /admin/customer-kyc` (`customer_kyc.view`): Filterable `DataTable` by reference/email/phone/masked ID, status, verification method/provider, document type, and date range, plus live KPI counts.
  - `GET /admin/customer-kyc/{verification:verification_reference}` (`customer_kyc.view`): Tabbed inspection view showing masked identifier, issuer/evidence reference, customer details, verification attempts, consent history, and immutable audit trail (`customer_kyc_events`).
  - `POST .../approve-manual` (`customer_kyc.review`): Requires evidence reference, verified name, document type, and audit reason (`AdminApproveManualKycRequest`).
  - `POST .../reject`, `POST .../request-reverification` (`customer_kyc.review`) & `POST .../revoke` (`customer_kyc.revoke`): Requires written justification (`AdminKycDecisionRequest`, min 10 chars).
- **Role Matrix (`App\Enums\AdminRole`):**
  - `SuperAdmin` & `Operations`: `view`, `review`, `revoke`
  - `PropertyVerification`: `view`, `review` (cannot revoke)
  - `Finance` & `CustomerSupport`: no KYC permissions (403 Forbidden).
