# CG-09 — Interactive Browser QA & Expo Build Readiness Report

## 1. Interactive Loopback Browser QA (`http://127.0.0.1:8099`)
Executed on the notification durability closure build via isolated SQLite QA database + loopback PHP server + headless webview browser (`4b0e791e-0eef-4e9c-8b4d-5f7d9b186c03`), after which the server process and temporary SQLite database were torn down completely.

| Portal | Verified Routes | Key Functional Checks | Telemetry |
| --- | --- | --- | --- |
| **Customer** | `/login`, `/notifications` | Signed in cleanly; confirmed `All Notifications (1)` / `Unread 1` and seeded alert `Booking Confirmed — TIJ-QA-101`; checked desktop (`1280x800`) and mobile (`390x844`) layout with zero horizontal overflow; signed out | 0 console errors, 0 page errors, 0 5xx |
| **Partner** | `/owner/login`, `/owner/notifications` | Signed in cleanly; confirmed `All Notifications (1)` / `Unread 1` and seeded alert `Reservation Confirmed — TIJ-QA-101`; checked desktop (`1280x800`) and mobile (`390x844`) layout with zero horizontal overflow; signed out | 0 console errors, 0 page errors, 0 5xx |
| **Admin** | `/admin/login`, `/admin/two-factor-challenge`, `/admin/notifications`, `/admin/notifications/templates`, `/admin/notifications/providers` | Verified Fortify 2FA gate + recovery code entry; confirmed `1 stale Sending (>5m) recoverable` metric; clicked `Retry` + `Requeue Delivery` on stale row `#3` (`Sending` -> `Queued` cleanly); verified `/templates` & `/providers` views | 0 console errors, 0 page errors, 0 5xx |

Prior UI preferences/Dark Mode QA was also completed on baseline `b72761d` (`2eb13a29-7af9-49e6-99db-0575e725d79f`).

## 2. Expo SDK 55 Build & Tooling Readiness
- **`npx expo-doctor`:** **`20 / 20` checks passed** (with zero issues detected).
- **`npx expo export --platform web`:** Bundled **`2,531` modules** cleanly in clean checkout `D:\tijum-ci-verify\apps\mobile` (temporary `dist/` directory deleted post-check).
- **Important Boundary Disclosure:** Native Android APK/AAB and iOS IPA binaries (`eas build`, `xcodebuild`, `./gradlew`), physical APNs/FCM push receipt delivery, and native Razorpay SDK UI sheets on physical devices were **not** executed in this Windows workspace because Apple Xcode/iOS Simulator, signed APNs/FCM project secrets, and EAS build execution run externally. Native JS bridge code (`apps/mobile/plugins/withRazorpayConfig.cjs`, `app.json`, `PushNotificationService`, `RazorpayPaymentService`) was validated via source/config inspection, Jest/Node unit tests with mocked bridges, Expo Doctor, and Metro export.
