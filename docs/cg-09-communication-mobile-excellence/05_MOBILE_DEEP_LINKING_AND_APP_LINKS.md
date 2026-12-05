# CG-09 — Mobile Deep Linking, Android Notification Channels & Well-Known Verification

## 1. Server Well-Known App Link Endpoints
- Controller: `App\Http\Controllers\Public\WellKnownLinksController`
- Config: `config/tijum.php` (`tijum.app_links` reading `TIJUM_APPLE_APP_ID`, `TIJUM_ANDROID_PACKAGE`, `TIJUM_ANDROID_SHA256_FINGERPRINTS`).
- Routes in `routes/web.php`:
  - `GET /.well-known/apple-app-site-association`
  - `GET /.well-known/assetlinks.json`
- Both endpoints **fail closed with HTTP 404 JSON** unless real production app identifiers/fingerprints are supplied via environment configuration (zero fabricated signing keys committed).

## 2. Mobile Deep-Link Routing & Auth Preservation
- Extracted pure TypeScript deep-link validation (`apps/mobile/src/utils/deepLinkValidation.ts`) imported by `PushNotificationService.validateDeepLink()` and testable directly under Node without React Native Flow syntax issues.
- Added `intendedRoute` onto `DeepLinkValidationResult`: when an unauthenticated user or wrong-role principal taps a Customer or Partner push notification, `NotificationNavigationHandler` stores `setPendingRedirect(validation.intendedRoute)` before redirecting to `/(auth)/customer-login` or `/(auth)/owner-login`. Both login screens validate role prefixes (`/(customer)` vs `/(partner)`) before consuming `pendingRedirect`.
- Expanded `apps/mobile/src/utils/deepLinkRouting.ts` to map `/reservations/:ref/review`, `/owner/dashboard`, `/owner/properties`, `/settings/security`, `/settings/notifications`, and `/owner/settings/notifications`.
- Expanded `apps/mobile/app.json` Android `intentFilters` with `/r`, `/my-support`, `/support-tickets`, `/rewards`, and `/settings`.

## 3. Native Channel Setup, Foreground Listeners & Badges
- `PushNotificationService.configureAndroidChannels()` creates high-importance Android notification channel `tijum_transactions` before token acquisition and during `NotificationNavigationHandler` mount on Android.
- Wired foreground notification receipt listener (`addNotificationReceivedListener`) and badge synchronization helpers (`Notifications.setBadgeCountAsync`) on notification open and inbox refresh.
- Fixed customer mobile inbox template guard from `owner.` to `partner.` alongside double-tap read locks and `(Unread)` accessibility labels.
