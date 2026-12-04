# CG-07: API v1 Contracts, Security, IDOR & RBAC Hardening

## 1. Versioned REST API v1 Enhancements (`App\Http\Controllers\Api\V1\Owner\`)

| Controller | Endpoint / Action | CG-07 Contract & Security Updates |
|---|---|---|
| `OwnerDashboardController` | `GET /api/v1/owner/dashboard` | Validates `range`, `from`, `to`, `property_id`; delegates to `PartnerAnalyticsService::buildDashboardAnalytics()`; preserves legacy keys while adding complete `analytics` payload (`operations`, `booking_metrics`, `duration_mix`, `trend`, `financial`, `rating`, `properties_breakdown`, `filter_options`) |
| `OwnerFinancialController` | `GET /api/v1/owner/financial/summary`, `settlements` | Reconciles `PartnerAnalyticsService` financials, exposes `transfer_pending` & date/`property_id` filters, includes `refund_deduction_minor`, exposes `bank_account_masked` & `bank_ifsc`, strictly redacts `admin_notes` and `approved_by_admin_id` |
| `OwnerReservationController` | `GET /api/v1/owner/reservations` | Validates ownership of `property_id` filter before querying (`403` on cross-owner `property_id`) |
| `OwnerReviewController` | `GET /api/v1/owner/reviews` | Validates ownership of `property_id` (`403` IDOR block); returns canonical `summary` metadata using `published_review_count` & `average_rating` |

## 2. Web Controller IDOR & RBAC Protections

- **Partner Portal (`Owner` guard):**
  - `Owner\DashboardController` — delegates `property_id` authorization to `PartnerAnalyticsService::resolveScopedProperties()` (`403` when targeting another partner's property).
  - `OwnerFrontDeskController`, `Owner\Reservations\ReservationController`, `Owner\OwnerReviewController`, `Owner\Financial\OwnerSettlementController` — reject cross-owner `property_id` filter inputs with HTTP `403` rather than silently returning empty arrays or leaking metadata.
- **Admin Portal (`Admin` guard):**
  - Route `GET /admin/reliability` (`admin.reliability.index`) protected by admin auth + 2FA + explicit RBAC roles: `super_admin`, `property_verification`, `operations`, `customer_support` (unauthorized admin roles receive `403`, unauthenticated requests redirect cleanly to `/admin/login`).
  - `AdminCustomerCaseController::updateStatus()` and `resolve()` validate `fault_attribution` against `Rule::in(CaseFaultAttribution::values())` and require `admin_note` when classifying/resolving protection cases.
  - `AdminReportExportController` enforces existing admin report export RBAC for `partner-reliability` CSV streams.

## 3. Privacy & Dependency Audit Hygiene

- Zero customer PII, bank secrets, API credentials, or scratch SQLite artifacts included in git.
- Customer Digital KYC flags verified clean in `config/tijum.php` (`CUSTOMER_KYC_ENABLED=false`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`, `CUSTOMER_KYC_PROVIDER=disabled`, `CUSTOMER_KYC_TEST_MODE=false`).
- `composer audit --no-interaction`: `No security vulnerability advisories found.`
- `npm audit --audit-level=high`: Reports 2 transitive dev/tooling advisories (`vite-plus <=1.5.0` CLI wrapper and `ws 8.0.0 - 8.22.2` dev WebSocket server) — neither executes inside deployed Laravel PHP runtime or production compiled Vite/Expo client bundles.
