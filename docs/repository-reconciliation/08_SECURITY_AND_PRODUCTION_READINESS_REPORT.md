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
- **Secrets Scan:** Audited the `4` newly tracked support/migration/config files (`CustomerPhone.php`, `WebPushEndpoint.php`, `metro.config.cjs`, phone migration) and full diff — `0` embedded credentials, tokens, API keys, or PII detected.
- **Root Web `npm audit --omit=dev` (Informational — Lockfiles Unchanged per Dependency Policy):**
  - Reported `1` high transitive advisory in `ws` (`8.0.0 - 8.22.2`, `GHSA-37g9-w4hg-h9qr`) via dev/Vite tooling runtime graph.
- **Mobile `apps/mobile` `npm audit --omit=dev` (Informational — Lockfiles Unchanged per Dependency Policy):**
  - Reported `9` advisories (`1` low, `4` moderate, `3` high, `1` critical) inside transitive Expo CLI / tooling packages (`cross-spawn`, `glob`, `minimatch`, `node-forge`, `terser`, `zod`, requiring `expo` upgrade if `--force` applied).
  - *Note:* Per strict dependency preservation rules, `package-lock.json` and `apps/mobile/package-lock.json` were intentionally not mutated without user approval. Evaluate patching `ws` / mobile CLI transitive packages in a separate maintenance dependency-update pass.
