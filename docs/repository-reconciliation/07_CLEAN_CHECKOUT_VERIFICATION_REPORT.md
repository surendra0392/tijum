# 07 — Clean-Checkout Verification Report

**Candidate Code Commit Verified:** `341b4f41140f7b3d0280542c9f8d0f49b232d7bd` (`341b4f4`)  
**Reconciliation Stack:** `b3557c2` -> `dab6112` -> `ccaac6c` -> `341b4f4`  
**Isolated Worktree Path:** `D:\tijum-ci-verify` (`git worktree add --detach`, removed after completion)  
**Dependency Isolation Proof:** Fresh `composer install` (`146` packages) and fresh `npm ci` (`250` root packages; clean mobile lockfile install) executed directly inside `D:\tijum-ci-verify` with zero junctions, symlinks, or `.env` reuse from the parent workspace.

---

## 1. Full Clean-Checkout Verification Results (`341b4f4`)

| Pipeline / Check | Command Executed in Clean Checkout | Observed Output / Counts | Verdict |
|---|---|---|---|
| **Composer Dependencies** | `composer install --no-interaction --prefer-dist --no-progress` | `146` installs from lockfile (`0` updates) | **PASSED** |
| **Pint Formatting** | `composer run lint:check` | `{"tool":"pint","result":"passed"}` | **PASSED** |
| **PHPStan Static Analysis** | `composer run types:check` | `{"tool":"phpstan","result":"passed","errors":0}` | **PASSED** |
| **Composer Security Audit** | `composer audit --no-interaction` | `No security vulnerability advisories found.` | **PASSED** |
| **Laravel Route Compilation** | `php artisan route:list --json` | `ROUTE_COUNT=646` (`0` exceptions) | **PASSED** |
| **Isolated SQLite Migrations** | `php artisan migrate:fresh --force --no-interaction` | All migrations executed cleanly (`2026_12_03_175128...` in `12.17ms`, KYC in `229.72ms`) | **PASSED** |
| **Full Tracked PHPUnit Suite** | `php vendor/bin/phpunit` (`SQLite :memory:`) | **`983` tests (`951` passed, `32` MySQL-skipped, `11,040` assertions, `0` failures, `332.6s`)** | **PASSED** |
| **MySQL 8 Migrations & Concurrency** | `migrate:fresh --force` + `phpunit -c phpunit.mysql.xml.dist --fail-on-skipped` (`tijum_test`) | **`32/32` passed (`185` assertions, `0` skipped, `0` failures, `64.3s`)** | **PASSED** |
| **Web Dependency Install** | `npm ci --no-audit --no-fund` | `250` packages installed from `package-lock.json` | **PASSED** |
| **Wayfinder Route Generation** | `php artisan wayfinder:generate --with-form --no-interaction` | Generated `resources/js/actions` & `resources/js/routes` cleanly | **PASSED** |
| **Web Lint (`vp lint`)** | `npx vp lint resources/js` | **`0` warnings, `0` errors** (`334` files, `111` rules) | **PASSED** |
| **Web TypeScript** | `npm run types:check` (`tsc --noEmit`) | Exit `0`, **`0` errors** | **PASSED** |
| **Web Production Vite Build** | `npm run build` (`vp build`) | **`2,720` modules transformed**, built in `55.06s` | **PASSED** |
| **Mobile Dependency Install** | `npm ci --no-audit --no-fund` (in `apps/mobile`) | Clean install from `apps/mobile/package-lock.json` | **PASSED** |
| **Mobile TypeScript & ESLint** | `npm run types:check` & `npm run lint` | Both exit `0` (**`0` errors, `0` warnings**) | **PASSED** |
| **Mobile Test Suite** | `npm test` | **`216/216` passed across `85` suites (`0` failed, `0` skipped, `1.50s`)** | **PASSED** |
| **Expo SDK & Health Checks** | `npx expo install --check` & `npx expo-doctor` | `Dependencies are up to date`; **`20/20` checks passed** | **PASSED** |
| **Mobile Metro Bundle Verification** | `npx expo export --platform web` (with `metro.config.cjs`) | **`2,529` modules bundled**, `32` assets, `entry-*.js` (`3.8MB`) exported cleanly | **PASSED** |

---

## 2. Exact `649` Local vs `646` Clean-Checkout Route Discrepancy

Comparing `php artisan route:list --json` under `APP_ENV=local` (`649` routes) against `APP_ENV=testing` (`646` routes) confirms the `3`-route difference consists exclusively of local-development diagnostic endpoints:

| Method | URI | Controller / Action |
|---|---|---|
| `GET\|HEAD` | `_inertia/devtools/entries` | `Inertia\DevTools\Http\EntriesController@index` |
| `GET\|HEAD` | `_inertia/devtools/entries/{id}` | `Inertia\DevTools\Http\EntriesController@show` |
| `POST` | `_boost/browser-logs` (`boost.browser-logs`) | Closure (Laravel Boost local browser log collector) |

All **`646`** application web, admin, owner, API v1, webhook, and KYC routes compile cleanly with **`0` missing routes**.

## 3. Remote GitHub Actions CI Verification (`d0d4c3e`)

- **Trigger Push:** `b3557c2..d0d4c3e main -> main` (`d0d4c3e39f32b446c40d8840cf293f24c97ff0a0`)
- **Workflow Run:** `#47254370091` (`https://github.com/surendra0392/tijum/actions/runs/47254370091`)
- **Overall Conclusion:** **`success`** (`0` GitHub deployments triggered)

| GitHub Actions Job | Job ID | Status | Conclusion |
|---|---|---|---|
| **`backend-and-web`** | `144777819807` | `completed` | **`success`** |
| **`mysql-concurrency`** | `144777819324` | `completed` | **`success`** |
| **`mobile`** | `144777819772` | `completed` | **`success`** |

## 4. Worktree Cleanup & Documentation-Only Final Commit Guarantee

- Temporary worktree `D:\tijum-ci-verify` and temporary verification outputs (`ci_verify.sqlite`, `.expo-verify-web`) were completely removed (`git worktree list` reports only `D:/Herd/tijum`).
- Commit 4 (`d0d4c3e`) and any subsequent acceptance documentation updates alter **only Markdown files** under `docs/repository-reconciliation/` and `docs/cg-01-customer-digital-kyc/19_FINAL_ACCEPTANCE_CHECKLIST.md`, preserving `100%` code/test parity with verified candidate commit `341b4f4`.
