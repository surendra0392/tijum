# 10 — Operations, Maintenance & Support Runbook (CG-01)

## 1. Scheduled Maintenance (`tijum:kyc:maintain`)
Registered in `routes/console.php` with `everyTenMinutes()->withoutOverlapping()`:
- Transitions active `initiated`, `in_progress`, and `pending_verification` attempts past `expires_at` (`session_ttl_minutes`, default `15`) to `expired` and wipes `hosted_url_encrypted`.
- Transitions `verified` records past `expires_at` (`verification_validity_days`, default `365`) to `expired` and emits an immutable `verification_expired_by_scheduler` audit event.
- Wipes `hosted_url_encrypted` on attempts completed over 24 hours ago.
- Deletes old `customer_kyc_webhook_events` older than `retention_days` (default `365`).

Manual invocation:
```bash
php artisan tijum:kyc:maintain
```

## 2. Transactional Notifications
Six `EssentialTransactional` events registered in `NotificationEventCatalogue` & `NotificationTemplateRegistry`:
- `kyc.initiated`
- `kyc.completed`
- `kyc.failed`
- `kyc.manual_review_required`
- `kyc.reverification_requested`
- `kyc.revoked`

## 3. Common Support Scenarios
- **Provider Outage (`503 KYC_PROVIDER_UNAVAILABLE`):** Advise guest that browsing/existing bookings are unaffected; if urgent, guest can submit `alternative_manual_review` via Passport/DL/Voter ID, reviewed by Operations/PropertyVerification admin under evidence-backed workflow.
- **Customer Changed Legal Name:** Automated trigger marks `reverification_required = true` and notifies customer (`kyc.reverification_requested`). Existing bookings remain intact; new bookings pause until fresh confirmation.
- **Suspicious Account / Disputed Identity:** SuperAdmin or Operations revokes via `/admin/customer-kyc/{ref}` with mandatory audit reason (`customer_kyc.revoke`), blocking new reservations without altering prior booking rights.
