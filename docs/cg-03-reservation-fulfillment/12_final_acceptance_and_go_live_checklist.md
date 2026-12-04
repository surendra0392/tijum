# CG-03 — Final Acceptance & Go-Live Checklist

## 1. Repository & Git Policy Compliance

- [x] Single-branch policy preserved: work committed solely on local `main` (`git branch --show-current === main`).
- [x] Zero feature branches created, zero history rewrites, zero force-pushes.
- [x] Remote `origin/main` left untouched at `70156a5df5adcb3e02b5c7762825d494f2d66af3` awaiting explicit user push authorization.
- [x] Pre-existing untracked benchmark (`tests/Feature/Performance/DatabaseBenchmarkTest.php`) preserved untouched and excluded from commits.
- [x] No dependency manifests (`composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `apps/mobile/package.json`, `apps/mobile/package-lock.json`) modified.
- [x] Production KYC defaults preserved disabled (`CUSTOMER_KYC_ENABLED=false`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`, `CUSTOMER_KYC_PROVIDER=disabled`, `CUSTOMER_KYC_TEST_MODE=false`).

## 2. Scope Discipline Audit

- **CG-02 Hold Verified:** No external occupancy tracking, walk-in bookings, offline tenant onboarding, channel-manager imports, or individual-bed property ERP features were introduced.

## 3. Rollout & Deployment Runbook (Upon Push Authorization)

1. Push approved local `main` commits to `origin/main` (`git push origin main`).
2. Wait for GitHub Actions workflows (Backend & Web, MySQL Concurrency, Mobile) to pass on the pushed SHA.
3. On staging/production during controlled deployment:
   - Execute `php artisan migrate --force` (runs `2026_12_04_120000_add_fulfillment_lifecycle_to_reservations_table.php` safely backfilling `checked_out` / `checked_in` stays while preserving `null` on historical unrecorded stays).
   - Confirm `TIJUM_NO_SHOW_GRACE_HOURS=0` (or set desired grace hours in env).
   - Confirm scheduler runs `tijum:send-notification-reminders` on schedule (`Asia/Kolkata`).
   - Confirm `public/build` compiled assets match the deployed commit.
4. Smoke-verify Customer Stay Detail, Partner Front Desk (`Arrivals`, `Departures`, `In-House`, `No-Shows`), Admin Operations (`Check-Ins`, `Check-Outs`, `Oversight Correction`), and Mobile v1 API endpoints.
