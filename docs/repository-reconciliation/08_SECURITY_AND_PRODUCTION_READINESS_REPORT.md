# 08 — Security and Production Readiness Report

## 1. Reconciled Security Controls Verified in Git (`ccaac6c`, `dab6112`, `341b4f4`)

| Security Control | Implementation & Verification |
|---|---|
| **Web Push SSRF Protection** | [`app/Support/WebPushEndpoint.php`](../../app/Support/WebPushEndpoint.php) restricts endpoints strictly to HTTPS port `443` without credentials/fragments on allowlisted hosts (`fcm.googleapis.com`, `updates.push.services.mozilla.com`, `*.push.apple.com`, `*.notify.windows.com`). Enforced on subscription creation (`WebPushSubscriptionController`) and delivery + redirect blocking via `Http::withoutRedirecting()` (`WebPushChannel`). Covered by `WebPushSubscriptionAndDeliveryTest`. |
| **RFC 8058 One-Click Unsubscribe Safety** | `NewsletterSubscriptionController` no longer mutates subscriber state on `GET` prefetch requests; `GET /unsubscribe/{token}` renders confirmation UI while `POST` performs transactional `lockForUpdate()` opt-out (`NewsletterAndEmailMarketingTest`). |
| **Signed Attachment Downloads** | Mobile customer & owner case attachment downloads issue short-lived (5-minute) `URL::temporarySignedRoute()` URLs served with `Cache-Control: private, no-store` (`CustomerProtectionController`, `OwnerCaseController`). |
| **Admin Seeder Environment Hardening** | `AdminSeeder` and `DatabaseSeeder` guard fixture admin creation strictly to `app()->environment(['local', 'testing'])` using `firstOrCreate`, verified by `AdminProvisioningTest`. |
| **Admin RBAC & Payment Access Scoping** | `AdminPaymentController` requires `payments.view`; `CreateAdminRefundRequest` enforces `Admin::canRefundPayments()`; `DashboardController`, `AdminDashboardMetricsService`, `AdminOperationsQueueService`, `AdminActivityFeedService`, and `AdminGlobalSearchService` redact finance/payment/operations metrics and search results by explicit role permissions (`AdminDashboardAccessTest`). |
| **Concurrency & Financial Integrity Locks** | Settlement funding reservation checks (`ApprovePartnerSettlement`, `ReleasePartnerSettlement`), inventory room removal guards (`SavePropertyRoom`, `UpdatePropertyRoomOperationalStatus`), transactional attendance updates (`Reservation::updateAttendance()`), and relocation matching/locking (`CreateRelocationOffer`, `ProcessRelocationDecision`) all execute under InnoDB row locks and pass all `32/32` `mysql-concurrency` tests. |
| **Customer Phone Uniqueness** | Canonical `10`-digit Indian normalization + abort-on-duplicate transactional migration (`2026_12_03_175128...`) enforces `users.phone` uniqueness without silent overwrites (`CustomerPhoneNormalizationAndMigrationTest`). |

---

## 2. Production KYC Disabled Defaults Verified

Confirmed present in `.env.example`, `phpunit.xml`, `phpunit.mysql.xml.dist`, and `config/tijum.php`:

```dotenv
CUSTOMER_KYC_ENABLED=false
CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false
CUSTOMER_KYC_PROVIDER=disabled
CUSTOMER_KYC_TEST_MODE=false
```

Production environments continue to forbid `sandbox` provider resolution (`InvalidProviderConfigurationException`) and `SandboxTestIdentityVerificationProvider::isAvailable()` returns `false`.

---

## 3. Dependency Vulnerability & Secrets Audit

- **Composer (`composer audit --no-interaction`):** `No security vulnerability advisories found.` (**`0` advisories**).
- **Secrets Scan:** Audited the `4` newly tracked support/migration/config files (`CustomerPhone.php`, `WebPushEndpoint.php`, `metro.config.cjs`, phone migration) and full diff (`b3557c2..d0d4c3e`) — `0` embedded credentials, tokens, API keys, or PII detected.
- **JavaScript Security Advisory Classification (`npm audit --omit=dev` — Lockfiles Preserved Unchanged):**

| Scope & Package | Severity & Range | Dependency Chain (`npm ls`) | Production Runtime Exposure |
|---|---|---|---|
| Root Web `ws` (`8.22.2`) | **High** (`GHSA-37g9-w4hg-h9qr`) | `vite-plus@1.4.0` -> `@vitest/browser@5.0.5` -> `ws@8.22.2` | **None** — Vitest browser runner dev/test tooling only; absent from built Vite assets and Laravel runtime. |
| Mobile `cross-spawn` (`7.0.6`) | **Critical** (`GHSA-ghv9-86vm-4v8m`) | `expo@55.0.32`/`expo-updates@55.0.33` -> `@expo/cli` / `@expo/spawn-async` -> `cross-spawn` | **None** — Developer/build CLI subprocess helper on host machine only; not bundled into Android/iOS JS runtime. |
| Mobile `zod`, `@expo/cli`, `expo` | **High** (`GHSA-mrhx-c7xc-m3w5`) | `expo@55.0.32` -> `@expo/cli@55.0.37` -> `zod@3.25.76` | **None** — CLI manifest/config validation tooling only (`fixAvailable` would downgrade `expo` to `52.0.49`, rejected to preserve Expo SDK 55). |
| Mobile `glob`, `minimatch`, `@expo/fingerprint`, `terser` | **Moderate** (`4`) | `@expo/*` CLI / `@react-native/codegen` / `metro-minify-terser@0.83.8` -> `terser@5.51.2` | **None** — Build-time bundling, fingerprinting, and minification tooling only. |
| Mobile `node-forge` (`1.4.3`) | **Low** (`GHSA-w73w-hhm4-q25p`) | `@expo/code-signing-certificates@0.0.6` -> `node-forge@1.4.3` | **None** — Offline EAS Update code-signing certificate CLI helper only. |

  *Disposition:* Zero production runtime exposure in either web or mobile artifacts; `package-lock.json` and `apps/mobile/package-lock.json` were preserved unchanged per dependency policy. Patch in a dedicated maintenance dependency-update pass when upstream Expo SDK 55 patch releases land.
