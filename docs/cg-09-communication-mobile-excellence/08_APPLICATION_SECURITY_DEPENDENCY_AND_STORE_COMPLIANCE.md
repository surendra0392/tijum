# CG-09 — Security Hardening, Dependency Audits & Store Compliance

## 1. Controlled Dependency Audit Results
- **PHP / Composer (`composer audit`):** `0` security advisories across all PHP dependencies.
- **Root Node Workspace (`npm audit`):** Resolved both baseline high advisories (`vite-plus@1.4.0`, `ws@8.22.2`) to **0 vulnerabilities** by updating to `vite-plus@^1.9.0` (`vite: npm:@voidzero-dev/vite-plus-core@8.4.0`), verified across clean `npm run types:check` and `npm run build` (`vp build`).
- **Mobile Workspace (`apps/mobile/npm audit`):** Executed non-force `npm audit fix`, reducing advisories from `22` (`1` critical `cross-spawn@7.0.6`, `3` high, `17` moderate, `1` low `node-forge@1.4.3`) down to `19` (`3` high `zod <4.6.6`, `16` moderate `glob`/`minimatch`). All remaining 19 entries are transitive Expo CLI / Metro / Jest / `@react-native/codegen` dev/build-tooling advisories whose only reported npm fix (`npm audit fix --force`) would force a breaking downgrade of `expo@~55.0.32` to `52.0.49` or upgrade `react-native` to `0.88.1`; no direct runtime exploitation path exists in the compiled app bundle, and upgrading must follow upstream Expo SDK releases.

## 2. Rate Limiting, Token Protection & Secret Hygiene
- Added explicit route throttling: `throttle:30,1` on customer & owner `/devices/register`, `/devices/unregister`, and Admin `/admin/notifications/{delivery}/retry`; verified `throttle:5,1` on `DELETE /api/v1/{customer|owner}/account`.
- Enforced `MobileDevice::$hidden = ['push_token', 'push_token_hash']`.
- Redacted sensitive fields from push notification `data` payloads (`sanitizePushData()`).

## 3. Apple App Store & Google Play Compliance
- Removed unused `NSLocationWhenInUseUsageDescription` from `apps/mobile/app.json` (no geolocation SDK is present in dependencies, avoiding App Store review rejection).
- Set `"microphonePermission": false` under `expo-image-picker` plugin configuration in `app.json` to suppress unnecessary `RECORD_AUDIO` permissions on Android.
- Implemented in-app password-confirmed self-service account deletion endpoints (`DELETE /api/v1/customer/account`, `DELETE /api/v1/owner/account`) and UI modals respecting statutory reservation/settlement retention rules cleanly (Apple App Store Guideline 5.1.1(v) & Google Play Data Deletion Policy).
- Preserved Customer Digital KYC (`CG-01`) disabled across all environments (`CUSTOMER_KYC_ENABLED=false`).
