# CG-09 — Mobile Device Token Lifecycle & Session Isolation

## 1. Persistent Installation Identity Across Logins/Logouts
- Previously, `SecureTokenStorage.getInstallationId()` delegated to the session-scoped `ACTIVE_DEVICE_SESSION_ID_KEY`, which was wiped by `clearActiveSession()` on every logout and created orphaned server `mobile_devices` rows on re-login.
- Updated `SecureTokenStorage.getInstallationId()` (`apps/mobile/src/auth/SecureTokenStorage.ts`) to persist a stable installation identifier under `DEVICE_INSTALLATION_ID_KEY = 'tijum_device_installation_id'`, preserved across `clearActiveSession()` and `cleanupLegacySlots()`.

## 2. Backend Token & Device Deactivation on Logout / Revoke-All
- Updated `CustomerAuthController::logout` & `OwnerAuthController::logout` to deactivate active `MobileDevice` records matching `device_installation_id` alongside token deletion.
- Updated `CustomerAuthController::revokeAll` & `OwnerAuthController::revokeAll` to deactivate **all** active `MobileDevice` rows belonging to the user or owner before deleting Sanctum tokens.

## 3. Offline Unregister & Pending Revocation Reconciliation
- `AuthContext::logoutInternal()` invokes `PushNotificationService.unregisterDevice(...)`, sends `device_installation_id` on `POST auth/{customer|owner}/logout` with `skipAuthInterceptor: true`, and records `deviceInstallationId` inside `recordPendingRevocation()` if offline.
- When `unregisterDevice()` encounters network failure while a token exists, it stores a `PendingDeviceUnregisterRecord` under `PENDING_DEVICE_UNREGISTER_KEY`, which `AuthContext::restoreAndVerifySession()` and `reconcilePendingRevocationQueue()` flush safely upon network recovery (ignoring 401 dead tokens and pruning >7 day stale records).
- Added a single-flight `unauthorizedInFlightRef` and `logoutInFlightRef` guard in `AuthContext.tsx` to prevent duplicate simultaneous `401` cascades during concurrent background API calls.
- Added `throttle:30,1` rate limiting on `POST` `/devices/register` and `DELETE` `/devices/unregister` in `routes/api.php`.
