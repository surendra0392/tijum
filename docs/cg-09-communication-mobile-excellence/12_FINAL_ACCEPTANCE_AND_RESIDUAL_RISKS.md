# CG-09 — Final Acceptance & Residual Risks

## 1. Acceptance Summary
All confirmed CG-09 notification durability, transactional delivery outbox persistence, lease recovery, device token lifecycle, push privacy, deep-linking, Customer & Partner mobile workflow parity, security hardening, and dependency remediation gaps have been resolved, verified across detached clean-checkout SQLite (`1,016/1,065`, `49` MySQL-only skipped) + real MySQL 8 concurrency (`49/49`) + Mobile (`236/236`) + Interactive Browser QA, and documented under `docs/cg-09-communication-mobile-excellence/`.

## 2. Guardrails & Boundaries Preserved
- **Single-Main-Branch Policy:** All commits stay strictly on `main`; ready for authorized fast-forward push to `origin/main` and remote GitHub Actions CI verification without deploying to staging/production.
- **No Unrequested Scope:** Zero chat/messaging/WhatsApp calling/enquiries added; zero partner booking approval gates; CG-02, CG-05, CG-06, CG-10 untouched.
- **Customer Digital KYC (CG-01):** Remains strictly disabled (`CUSTOMER_KYC_ENABLED=false`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`, `CUSTOMER_KYC_PROVIDER=disabled`, `CUSTOMER_KYC_TEST_MODE=false`).

## 3. External & Pre-Store Residual Dependencies
1. **Universal Links / App Links Activation:** Set production `TIJUM_APPLE_APP_ID` and `TIJUM_ANDROID_SHA256_FINGERPRINTS` environment secrets before app-store verification (`/.well-known/*` intentionally returns 404 until populated).
2. **Expo SDK 55 Transitive Tooling Advisories:** `19` non-force-fixable moderate/high advisories (`zod <4.6.6`, `glob`, `minimatch`) inside `@expo/cli` / `react-native@0.83.10` build dependencies await future Expo SDK upgrades.
3. **Physical Device / Store Binary Validation:** Execute EAS Android & iOS native builds plus live device APNs/FCM + Razorpay sandbox checkout sign-off during release candidate validation before store submission.
