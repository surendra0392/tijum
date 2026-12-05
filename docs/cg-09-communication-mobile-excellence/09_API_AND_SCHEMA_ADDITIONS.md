# CG-09 — Database Schema, API Routes & OpenAPI Reconciliation

## 1. Additive Schema Migration
- File: `database/migrations/2026_12_05_025745_add_delivery_lease_and_recovery_fields_to_notification_deliveries_table.php`
- Columns added to `notification_deliveries`: `claimed_at`, `claim_token`, `next_retry_at`, `metadata`.
- Indexes added: `nd_status_claimed_idx` (`status`, `claimed_at`), `nd_status_retry_idx` (`status`, `next_retry_at`).
- MySQL 8 rollback & re-apply tested directly against `tijum_ci_test` (`migrate:rollback --step=1` -> `421.30ms`; `migrate --force` -> `437.02ms`).

## 2. New & Hardened Endpoints (`672` Active Total Routes)
| Method | URI | Name | Middleware / Guard | Notes |
| --- | --- | --- | --- | --- |
| `DELETE` | `/api/v1/customer/account` | `api.v1.customer.account.destroy` | `auth:sanctum`, `auth.customer`, `throttle:5,1` | Requires current password; blocks with `422 ACCOUNT_DELETION_BLOCKED` if reservations exist |
| `DELETE` | `/api/v1/owner/account` | `api.v1.owner.account.destroy` | `auth:sanctum`, `auth.owner`, `throttle:5,1` | Requires current password; blocks with `422 PARTNER_ACCOUNT_DELETION_BLOCKED` if properties/settlements exist |
| `POST` / `DELETE` | `/api/v1/customer/devices/{register,unregister}` | `api.v1.customer.devices.*` | `auth:sanctum`, `auth.customer`, `throttle:30,1` | Device push registration & revocation |
| `POST` / `DELETE` | `/api/v1/owner/devices/{register,unregister}` | `api.v1.owner.devices.*` | `auth:sanctum`, `auth.owner`, `throttle:30,1` | Partner push registration & revocation |
| `GET` | `/.well-known/apple-app-site-association` | `well-known.aasa` | Public | Returns 404 JSON until `TIJUM_APPLE_APP_ID` is set |
| `GET` | `/.well-known/assetlinks.json` | `well-known.assetlinks` | Public | Returns 404 JSON until `TIJUM_ANDROID_SHA256_FINGERPRINTS` is set |

## 3. OpenAPI & Route Inventory Updates
Updated `docs/api/TIJUM_API_ROUTE_INVENTORY.md` and `docs/api/openapi-v1.yaml` (`deleteCustomerAccount`, `deleteOwnerAccount`) to match Laravel routes and controller validation contracts.
