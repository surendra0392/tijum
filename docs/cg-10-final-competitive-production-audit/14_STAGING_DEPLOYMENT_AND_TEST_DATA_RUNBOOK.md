# TIJUM — CG-10C: CONTROLLED STAGING DEPLOYMENT & APPLICATION ACCEPTANCE

## 1. Acceptance Baseline

- **Deployed source SHA**: `4102b6837a964e0dfc8e3151887482db65cde662`
- **Local HEAD = origin/main**: `4102b6837a964e0dfc8e3151887482db65cde662`
- **Remote CI**: All three jobs passed (backend-and-web, mysql-concurrency, mobile) — run `47506304616`
- **CG-10A/B**: Officially closed and accepted.

## 2. Staging Infrastructure Status

**Status: NOT YET VERIFIED — Requires project owner action.**

The following items could NOT be verified from the repository alone and require direct hosting environment inspection by the project owner:

| Item | Status | Evidence Source |
|---|---|---|
| DNS resolution (staging.tijum.com) | **Unverified** | Requires `nslookup`/`dig` from project owner environment |
| HTTPS certificate | **Unverified** | Requires browser/curl inspection |
| Hosting document root | **Unverified** | Requires hosting panel access |
| PHP 8.4 + extensions | **Unverified** | Requires `php -v` on hosting server |
| MySQL 8.0+ | **Unverified** | Requires hosting panel/CLI access |
| Database configuration | **Unverified** | Requires hosting panel access |
| File storage | **Unverified** | Requires hosting panel access |
| Composer availability | **Unverified** | Requires SSH/CLI access |
| Queue processing | **Unverified** | Requires hosting panel/CLI access |
| Cron/scheduler | **Unverified** | Requires hosting panel access |
| Cache/locking support | **Unverified** | Requires hosting configuration inspection |
| Deployment method | **Unverified** | Requires hosting panel access |

## 3. Environment Isolation Requirements

The following `.env` configuration must be established on staging (separate from production):

```dotenv
APP_NAME="TIJUM Staging"
APP_ENV=staging
APP_KEY=<generate-new-key>
APP_DEBUG=false
APP_URL=https://staging.tijum.com

DB_CONNECTION=mysql
DB_HOST=<staging-db-host>
DB_PORT=3306
DB_DATABASE=tijum_staging
DB_USERNAME=tijum_staging_user
DB_PASSWORD=<staging-db-password>

SESSION_DRIVER=database
SESSION_DOMAIN=staging.tijum.com
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database

TRUSTED_PROXIES=<staging-proxy-ips>

# Razorpay TEST mode only
RAZORPAY_KEY_ID=rzp_test_...
RAZORPAY_KEY_SECRET=<test-secret>
RAZORPAY_WEBHOOK_SECRET=<test-webhook-secret>

# KYC disabled
CUSTOMER_KYC_ENABLED=false
CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false
CUSTOMER_KYC_PROVIDER=disabled
CUSTOMER_KYC_TEST_MODE=false

# Staging indexing protection
# (handled by PublicPageController/PropertySearchController automatically when APP_ENV != production)
```

## 4. Staging Deployment Runbook

### Step 1: Verify hosting prerequisites
```bash
php -v                    # Must be 8.4+
php -m | grep -i pdo      # Must include pdo_mysql
mysql --version           # Must be 8.0+
composer --version         # Must be available
```

### Step 2: Clone repository
```bash
cd /path/to/staging/document/root/parent
git clone https://github.com/surendra0392/tijum.git tijum-staging
cd tijum-staging
git checkout 4102b6837a964e0dfc8e3151887482db65cde662
```

### Step 3: Install dependencies
```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

### Step 4: Configure environment
```bash
cp .env.example .env
# Edit .env with staging-specific values (see Section 3)
php artisan key:generate
```

### Step 5: Set document root
Configure web server document root to point to `public/` directory.

### Step 6: Set permissions
```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### Step 7: Create staging database
```sql
CREATE DATABASE tijum_staging CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'tijum_staging_user'@'localhost' IDENTIFIED BY '<password>';
GRANT ALL PRIVILEGES ON tijum_staging.* TO 'tijum_staging_user'@'localhost';
FLUSH PRIVILEGES;
```

### Step 8: Run migrations
```bash
php artisan migrate --force
```

### Step 9: Configure storage
```bash
php artisan storage:link
```

### Step 10: Cache configuration
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Step 11: Configure queue worker
If Supervisor is available:
```bash
php artisan queue:work --daemon --tries=3 --timeout=120
```
If cron-only (shared hosting):
```bash
# Add to crontab:
* * * * * cd /path/to/tijum-staging && php artisan schedule:run >> /dev/null 2>&1
```

### Step 12: Configure scheduler
The `routes/console.php` registers scheduled commands. Verify with:
```bash
php artisan schedule:list
```

### Step 13: Verify HTTPS and access restrictions
- Confirm `https://staging.tijum.com` loads
- Confirm `APP_DEBUG=false` (no stack traces exposed)
- Confirm staging robots.txt returns `noindex, nofollow`

### Step 14: Smoke test
```bash
curl -s https://staging.tijum.com | head -5
php artisan tinker --execute 'echo "DB: " . DB::connection()->getDatabaseName();'
```

## 5. Queue & Scheduler Configuration

Scheduled commands from `routes/console.php`:
- `tijum:recover-notification-deliveries` (every 5 minutes)
- `tijum:process-account-deletion-requests` (daily)
- `tijum:reconcile-refunds` (every 10 minutes, if payment recovery enabled)
- `tijum:reconcile-payment-events` (every 10 minutes, if payment recovery enabled)
- `tijum:reconcile-route-transfers` (every 10 minutes, if route recovery enabled)
- `tijum:poll-push-receipts` (every 5 minutes)
- `tijum:send-notification-reminders` (every 15 minutes)

Queue driver: `database` (no Redis required). Worker: `php artisan queue:work`.

## 6. Razorpay Sandbox Configuration

Required from project owner:
- Razorpay Test Mode API Key ID (`rzp_test_...`)
- Razorpay Test Mode API Key Secret
- Razorpay Test Mode Webhook Secret
- Webhook URL: `https://staging.tijum.com/api/v1/payments/razorpay/webhook`

**No live credentials. No genuine payments.**

## 7. Notification Provider Configuration

Required from project owner:
- SMTP credentials for test email delivery (or use Mailtrap/Mailhog for staging)
- Expo push notification access token (if testing push)
- Authorized test recipient email addresses

## 8. Synthetic Test Data

Prepare via Laravel seeders/factories:
- 2+ customer accounts
- 2+ partner accounts
- 1+ property with private and shared rooms
- Daily, weekly, monthly packages
- Food-inclusive and non-food-inclusive properties
- Confirmed, upcoming, checked-in, completed reservations
- Stay extensions
- Cancellation/refund scenarios
- Customer protection cases
- Restricted admin roles

**Do not commit test credentials to Git.** Provide test account details securely to the project owner.

## 9. Android Staging APK Preparation

Once staging API is operational:

### Build configuration
Update `apps/mobile/eas.json` staging profile:
```json
{
  "staging": {
    "env": {
      "EXPO_PUBLIC_API_URL": "https://staging.tijum.com/api/v1"
    }
  }
}
```

### Build command
```bash
cd apps/mobile
eas build --platform android --profile staging
```

### Requirements
- Expo account access
- EAS build credits (free tier available)
- No Google Play account needed for direct APK download

### APK verification
- API base URL points to staging.tijum.com
- Application identity preserved
- TIJUM branding intact
- Native Razorpay test-mode integration
- Push notification configuration (Expo)

## 10. Physical Android Device Test Checklist

For the project owner to execute on a real Android device:

1. Install APK (enable "Unknown sources" if needed)
2. Launch app — verify TIJUM splash screen
3. Login with test customer account
4. Search properties — verify results load
5. View property details — verify food inclusion, pricing
6. Select package (daily/weekly/monthly)
7. Create booking — verify quotation
8. Sandbox payment (UPI/card test)
9. Verify booking confirmation
10. Check notification centre
11. View receipt
12. Stay extension — verify additional payment
13. Logout and switch accounts
14. Partner login — verify dashboard
15. Room allocation — verify booking appears
16. Check-in — verify status update
17. Checkout — verify completion
18. Verify refund visibility

Record: device model, Android version, app version, source commit, observed results.

## 11. iOS Preparation

Required from project owner:
- macOS with Xcode (or authorized cloud build service)
- Apple Developer Account
- Signing certificates and provisioning profiles
- APNs credentials for push notifications
- Universal Links configuration (apple-app-site-association already configured in WellKnownLinksController)

**iOS is NOT a blocker for website/Android staging testing.**

## 12. Remaining External Dependencies

| Dependency | Status | Required For |
|---|---|---|
| Hosting access verification | Pending | All staging work |
| Staging database creation | Pending | Migration execution |
| Razorpay test credentials | Pending | Payment verification |
| SMTP/test email config | Pending | Notification verification |
| Expo build access | Pending | Android APK |
| Physical Android device | Pending | Device acceptance |
| Apple Developer account | Pending | iOS build |

## 13. Remaining Production Blockers

All P1 blockers from CG-10A/B remain:
- Staging environment provisioning
- Razorpay live merchant activation
- Google Play Developer onboarding
- Apple Developer onboarding
- Physical device testing
- Sandbox provider verification
- Native device acceptance

## 14. Project Owner Action Items

1. **Verify hosting**: Run `php -v`, `mysql --version`, `composer --version` on staging server
2. **Create staging database**: Execute SQL from Section 4, Step 7
3. **Configure .env**: Use template from Section 3
4. **Deploy code**: Follow runbook in Section 4
5. **Obtain Razorpay test credentials**: From Razorpay Dashboard (Test Mode)
6. **Configure SMTP**: Provide test email credentials
7. **Build Android APK**: Run `eas build` when staging API is live
8. **Test on physical device**: Execute checklist from Section 10
9. **Report results**: Share device model, results, and any issues

## 15. CG-10C Status

**CG-10C is PARTIALLY COMPLETE.** All staging deployment infrastructure, runbooks, and test procedures have been prepared. Actual deployment and verification require project owner action on the hosting environment. No staging deployment has been executed. No production deployment has been performed.

**Production readiness**: NOT declared. Website, API, Android, and iOS all remain NO-GO pending actual staging verification.
