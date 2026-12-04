# CG-03 — Final Acceptance & Go-Live Checklist

## 1. Repository & Git Policy Compliance

- [x] Single-branch policy preserved: work committed solely on local `main` (`git branch --show-current === main`).
- [x] Zero feature branches created, zero history rewrites, zero force-pushes.
- [x] Fast-forward relationship verified against `origin/main` (`70156a5df5adcb3e02b5c7762825d494f2d66af3`).
- [x] Pre-existing untracked benchmark (`tests/Feature/Performance/DatabaseBenchmarkTest.php`) preserved untouched and excluded from commits.
- [x] No dependency manifests (`composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `apps/mobile/package.json`, `apps/mobile/package-lock.json`) modified.
- [x] Production KYC defaults preserved disabled (`CUSTOMER_KYC_ENABLED=false`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`, `CUSTOMER_KYC_PROVIDER=disabled`, `CUSTOMER_KYC_TEST_MODE=false`).

## 2. Scope Discipline Audit

- **CG-02 Hold Verified:** No external occupancy tracking, walk-in bookings, offline tenant onboarding, channel-manager imports, or individual-bed property ERP features were introduced.
- **No-Show & Settlement Protection Verified:** `TIJUM_NO_SHOW_GRACE_HOURS=0` acts solely as an earliest-reporting floor (no automatic cancellation/forfeiture/room release), physical rooms remain protected until admin `confirm_no_show`, checked-in overdue-checkout stays hold cleanly from settlements until checkout resolution, and all post-attendance/no-show customer protection & support rights remain open.

## 3. Authorized Push & Staging/Production Prerequisites

1. Fast-forward push approved local `main` commits (`f698818` + final docs commit) to `origin/main` (`git push origin main`).
2. Confirm GitHub Actions workflow `.github/workflows/tests.yml` completes with `SUCCESS` across all three jobs (`backend-and-web`, `mysql-concurrency`, `mobile`).
3. On staging/production during controlled deployment (not yet executed):
   - Execute `php artisan migrate --force` (runs `2026_12_04_120000_add_fulfillment_lifecycle_to_reservations_table.php` safely backfilling `checked_out` / `checked_in` stays while preserving `null` on historical unrecorded stays).
   - Confirm `TIJUM_NO_SHOW_GRACE_HOURS=0`, `CUSTOMER_KYC_ENABLED=false`, and `Asia/Kolkata` scheduler execution for `tijum:send-notification-reminders`.
   - Confirm compiled Vite assets (`public/build`) match the deployed commit.
   - Smoke-verify Customer Stay Detail, Partner Front Desk (`Arrivals`, `Departures`, `In-House`, `No-Shows`), Admin Operations (`Check-Ins`, `Check-Outs`, `Oversight Correction`), and Mobile v1 API endpoints.
