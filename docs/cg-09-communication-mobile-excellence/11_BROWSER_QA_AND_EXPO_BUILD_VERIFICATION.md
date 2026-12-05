# CG-09 — Interactive Browser QA & Expo Build Readiness Report

## 1. Interactive Loopback Browser QA (`http://127.0.0.1:8099`)
Executed via isolated SQLite QA database + `php artisan serve` + headless webview browser (`2eb13a29-7af9-49e6-99db-0575e725d79f`), then server process and temporary DB were torn down completely.

| Portal | Verified Routes | Key Functional Checks | Telemetry |
| --- | --- | --- | --- |
| **Customer** | `/login`, `/notifications`, `/settings/notifications` | Signed in cleanly; verified seeded alert rendered; toggled `push_operational` off/save/reload/restore; checked Light & Dark modes (`html.dark`) + `390x844` mobile overflow (`375px` width) | 0 console errors, 0 page errors, 0 5xx |
| **Partner** | `/owner/login`, `/owner/notifications`, `/owner/settings/notifications` | Signed in cleanly; confirmed neutral operational wording (0 booking-approval claims); verified seeded alert; toggled & persisted `push_operational`; checked `390x844` mobile layout | 0 console errors, 0 page errors, 0 5xx |
| **Admin** | `/admin/login`, `/admin/two-factor-challenge`, `/admin/notifications`, `/admin/notifications/templates`, `/admin/notifications/providers` | Verified Fortify 2FA gate + recovery code entry; confirmed `Push` channel filter/badge; verified `"1 stale Sending (>5m) recoverable"` metric; clicked `Retry` on stalled row `#3` (`Sending` -> `Queued` cleanly); tested template preview & provider cards in Light/Dark & mobile viewports | 0 console errors, 0 page errors, 0 5xx |

## 2. Expo SDK 55 Build & Tooling Readiness
- **`npx expo install --check`:** `Dependencies are up to date`.
- **`npx expo-doctor`:** **`20 / 20` checks passed** (with zero issues detected).
- **`npx expo export --platform web`:** Bundled **`2,530` modules** cleanly (temporary `dist/` directory deleted post-check).
- **Important Boundary Disclosure:** Native Android APK/AAB and iOS IPA binaries (`eas build`, `xcodebuild`, `./gradlew`), physical APNs/FCM push receipt delivery, and native Razorpay SDK UI sheets on physical devices were **not** executed in this Windows workspace because Apple Xcode/iOS Simulator, signed APNs/FCM project secrets, and EAS build execution run externally. Native JS bridge code (`apps/mobile/plugins/withRazorpayConfig.cjs`, `app.json`, `PushNotificationService`, `RazorpayPaymentService`) was validated via source/config inspection, Jest/Node unit tests with mocked bridges, Expo Doctor, and Metro export.
