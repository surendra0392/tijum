# CG-09 — Channel Providers, Expo Push Receipts & Privacy Sanitization

## 1. Expo Push Notification Hardening (`PushNotificationChannel` & `ExpoReceiptService`)
- **Strict Payload Data Allowlist (`sanitizePushData`):** Restricts push notification `data` exclusively to safe navigation keys (`delivery_id`, `event_id`, `template_code`, `action_url`, `booking_reference`, `extension_reference`, `case_reference`, `ticket_reference`, `settlement_reference`, `review_id`). Sensitive values (`reason`, `resolution_summary`, `failure_reason`, `customer_name`, `document_type`, `otp_code`, `password`, `token`, `secret`) are never included in push payloads.
- **Multi-Device Ticket Mapping:** `PushNotificationChannel` maps each real Expo ticket ID returned by `exp.host/--/api/v2/push/send` into `$delivery->metadata['expo_tickets'][$ticketId] = $device->id` without generating synthetic fallback ticket IDs.
- **Selective Per-Device Revocation:** Both immediate send errors (`DeviceNotRegistered`) and deferred receipt polling in `ExpoReceiptService::pollReceipts()` deactivate **only** the targeted `MobileDevice` matching the unregistered ticket while preserving other active devices for that user.
- **Transient Fault Handling:** HTTP `429` (honoring `Retry-After` when present), `5xx`, and `ConnectionException` throw `RetryableNotificationException` (`EXPO_PUSH_HTTP_429`, etc.) when invoked from an async retryable job.
- **Channel Fallback:** When push delivery fails permanently or all devices revoke on WebPush-enabled accounts, `SendNotificationDeliveryJob` preserves/records fallback visibility cleanly.

## 2. Email & SMS Transport Classification
- **Email (`EmailNotificationChannel`):** Validates destination format prior to dispatch; masks SMTP credentials in logs; classifies SMTP `421`/`450`/`451`/`452`/connection timeouts as `RetryableNotificationException`, while classifying SMTP `5xx` auth/mailbox rejections as permanent `Failed`.
- **SMS (`SmsGatewayManager`):** Enforces channel toggle, registered `dltTemplateId`, and Indian mobile format before calling MSG91 Flow API; classifies HTTP `429`/`5xx`/connection failures as transient `RetryableNotificationException` while failing closed on missing DLT IDs or invalid phone numbers.

## 3. Data & Token Privacy
- `App\Models\MobileDevice` declares `protected $hidden = ['push_token', 'push_token_hash'];` to prevent raw push tokens from leaking into JSON API responses.
- Customer and Owner REST v1 inboxes (`index()`, `unreadCount()`) filter strictly to `[Delivered, Read]` so failed, suppressed, or queued alerts never inflate unread counts or leak prematurely.
