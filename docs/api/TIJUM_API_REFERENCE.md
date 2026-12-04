# TIJUM REST API V1 SPECIFICATION & DEVELOPER REFERENCE

**Document Reference:** `TIJUM-API-REF-V1.0-2026`  
**Base URL:** `https://tijum.com/api/v1` (Local dev: `http://tijum.test/api/v1`)  
**Protocol:** HTTPS | JSON Payloads (`Accept: application/json`, `Content-Type: application/json`)  
**Authentication:** Bearer Tokens via Laravel Sanctum  

---

## 1. GLOBAL STANDARDS & CONVENTIONS

### 1.1 Request Headers
```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <sanctum_personal_access_token>
X-Device-Platform: android | ios | web
X-App-Version: 1.0.0
```

### 1.2 Response Envelope
All API V1 endpoints return standard response envelopes:
```json
{
  "success": true,
  "data": { ... },
  "message": "Optional human-readable confirmation message",
  "meta": { ... }
}
```

### 1.3 Error Structure
```json
{
  "success": false,
  "message": "Validation failed / Unauthorized / Not found",
  "errors": {
    "field_name": ["Specific validation error message"]
  },
  "error_code": "RESOURCE_NOT_FOUND | UNPROCESSABLE_ENTITY | RATE_LIMIT_EXCEEDED"
}
```

---

## 2. PUBLIC CATALOG & SEARCH APIS

### 2.1 Get Global Configuration
- **Endpoint:** `GET /public/config`
- **Auth:** None (Public)
- **Response:**
```json
{
  "success": true,
  "data": {
    "app_name": "TIJUM",
    "version": "1.0.0",
    "currency": {
      "code": "INR",
      "symbol": "₹",
      "minor_unit": 2
    },
    "stay_timing_policy": {
      "check_in_time": "09:00:00",
      "check_out_time": "08:00:00",
      "description": "Check-in from 09:00 • Checkout by 08:00"
    },
    "categories": [
      { "id": 1, "name": "Hostels & PG", "slug": "hostels-pg" },
      { "id": 2, "name": "Homestays", "slug": "homestays" },
      { "id": 3, "name": "Co-Living", "slug": "co-living" }
    ],
    "support": {
      "phone": "8142334033",
      "email": "support@tijum.com",
      "whatsapp": "8142334033",
      "whatsapp_url": "https://wa.me/918142334033",
      "help_url": "https://tijum.com/faqs"
    },
    "contact": {
      "phone": "8142334033",
      "whatsapp": "8142334033",
      "email": "support@tijum.com",
      "partners_email": "partners@tijum.com",
      "hours": "Monday – Saturday: 9:00 AM – 8:00 PM IST",
      "address": "TIJUM Marketplace Pvt. Ltd., Level 4, Cyber Gateway, HITEC City, Hyderabad, Telangana 500081, India"
    },
    "social": {
      "facebook": {
        "username": "tijum.official",
        "url": "https://facebook.com/tijum.official"
      },
      "instagram": {
        "username": "tijum.official",
        "url": "https://instagram.com/tijum.official"
      },
      "whatsapp": {
        "number": "8142334033",
        "url": "https://wa.me/918142334033"
      }
    }
  }
}
```

### 2.2 Submit Contact / Inquiries
- **Endpoint:** `POST /public/contact`
- **Auth:** None (Public)
- **Rate Limit:** 30/min
- **Payload:**
```json
{
  "name": "Anitha Reddy",
  "email": "anitha@example.com",
  "mobile": "+91 9876543210",
  "subject": "booking",
  "message": "Inquiring about monthly hostel stay in Hyderabad."
}
```
- **Response:**
```json
{
  "success": true,
  "data": {
    "status": "received",
    "subject": "booking",
    "subject_label": "Stay / Booking Assistance",
    "whatsapp_url": "https://wa.me/918142334033?text=...",
    "channels": {
      "support_email": "support@tijum.com",
      "whatsapp_desk": "8142334033"
    }
  },
  "message": "Thank you for reaching out! Our team will contact you shortly."
}
```

### 2.3 Property Search & Filters
- **Endpoint:** `GET /public/properties`
- **Query Parameters:**
  - `city`: City ID or slug (e.g. `vijayawada`)
  - `category`: Category slug (`hostels-pg`, `homestays`, `co-living`)
  - `check_in`: Date (`YYYY-MM-DD`)
  - `check_out`: Date (`YYYY-MM-DD`)
  - `min_price`: Integer paise
  - `max_price`: Integer paise
  - `page`: Integer page number
- **Response:** Paginated list of property cards with image URLs, category badges, rating stats, and starting base rates.

---

## 3. CHECKOUT, PRICING QUOTE & RESERVATIONS

### 3.1 Quote Reservation Pricing
- **Endpoint:** `POST /customer/reservations/quote/{property}`
- **Payload:**
```json
{
  "room_type_id": 12,
  "check_in_date": "2026-12-01",
  "check_out_date": "2026-12-05",
  "guests_count": 2,
  "early_arrival_requested": true,
  "coupon_code": "WELCOME10",
  "redeem_points": 500
}
```
- **Response:**
```json
{
  "success": true,
  "data": {
    "nights": 4,
    "gross_amount_minor": 800000,
    "coupon_discount_minor": 80000,
    "points_discount_minor": 50000,
    "points_redeemed": 500,
    "early_arrival_fee_minor": 0,
    "tax_amount_minor": 80400,
    "total_amount_minor": 750400,
    "currency": "INR"
  }
}
```

### 3.2 Create Reservation (Initiate Hold)
- **Endpoint:** `POST /customer/reservations`
- **Payload:**
```json
{
  "room_type_id": 12,
  "check_in_date": "2026-12-01",
  "check_out_date": "2026-12-05",
  "guests_count": 2,
  "early_arrival_requested": true,
  "guest_name": "Ravi Kumar",
  "guest_phone": "+919876543210",
  "coupon_code": "WELCOME10",
  "redeem_points": 500
}
```
- **Response:**
```json
{
  "success": true,
  "data": {
    "booking_reference": "TIJUM-2026-928174",
    "status": "hold",
    "hold_expires_at": "2026-11-15T01:25:00Z",
    "payable_amount_minor": 750400
  }
}
```

### 3.3 Verify Payment (Automatic Confirmation)
- **Endpoint:** `POST /customer/reservations/{reference}/payment/verify`
- **Payload:**
```json
{
  "razorpay_order_id": "order_H7xK9l0PmNw",
  "razorpay_payment_id": "pay_K8vL2o0QnRz",
  "razorpay_signature": "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855"
}
```
- **Response:**
```json
{
  "success": true,
  "data": {
    "booking_reference": "TIJUM-2026-928174",
    "status": "confirmed",
    "confirmed_at": "2026-11-15T01:12:00Z",
    "message": "Payment verified and booking confirmed instantly."
  }
}
```

### 3.4 Instant Stay Extensions (CG-08)
- `GET /customer/reservations/{reference}/extensions/options` — Returns eligibility, active pending hold (if any), and live Daily (+1d), Weekly (+7d), and Monthly (+30d) package quotes with same-room continuity verification.
- `POST /customer/reservations/{reference}/extensions` — Creates an `awaiting_payment` stay extension hold (`duration_type`: `daily` | `weekly` | `monthly`, `submission_token`, optional `expected_total_amount_minor`, `quote_hash`).
- `POST /customer/reservations/{reference}/extensions/{extensionReference}/payment/initiate` — Creates or retrieves idempotent Razorpay order for the extension hold.
- `POST /customer/reservations/{reference}/extensions/{extensionReference}/payment/verify` — Verifies Razorpay signature and instantly confirms the continuous extension (no partner approval required), advancing `effective_checkout_date` while preserving immutable original `checkout_date`.
- `GET /customer/reservations/{reference}/extensions/{extensionReference}/payment/status` — Returns extension payment & confirmation state for mobile/web polling.
- `POST /customer/reservations/{reference}/extensions/{extensionReference}/cancel` — Cancels an unpaid `awaiting_payment` extension hold without altering the original confirmed reservation.

---

## 4. REWARDS & LOYALTY POINTS APIS

### 4.1 Points Balance & Overview
- **Endpoint:** `GET /customer/rewards/overview`
- **Auth:** Sanctum (`role:customer`)
- **Response:**
```json
{
  "success": true,
  "data": {
    "balance_points": 1250,
    "held_points": 0,
    "lifetime_earned": 3500,
    "lifetime_redeemed": 2250,
    "point_value_inr": 1.0,
    "referral_code": "TIJUM-RAVI99",
    "total_referrals": 4,
    "completed_referrals": 3
  }
}
```

### 4.2 Points Ledger
- **Endpoint:** `GET /customer/rewards/points/ledger`
- **Auth:** Sanctum (`role:customer`)
- **Response:** Double-entry list of points credits, debits, and unexpired balances.

---

## 5. PARTNER / OWNER PORTAL APIS

### 5.1 Owner Profile
- **Endpoint:** `GET /owner/profile`
- **Auth:** Sanctum (`role:owner`)
- **Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Anitha Reddy",
    "email": "anitha.reddy@tijum.com",
    "phone": "+91 9849122334",
    "status": "active",
    "status_label": "Active",
    "is_verified": true,
    "can_sign_in": true,
    "account_type": "partner",
    "created_at": "2026-11-10T12:00:00Z"
  }
}
```

### 5.2 Update Owner Profile
- **Endpoint:** `PUT /owner/profile`
- **Auth:** Sanctum (`role:owner`)
- **Payload:**
```json
{
  "name": "Anitha Reddy",
  "email": "anitha.reddy@tijum.com",
  "phone": "+91 9849122334"
}
```

### 5.3 Update Owner Password
- **Endpoint:** `PUT /owner/password`
- **Auth:** Sanctum (`role:owner`)
- **Payload:**
```json
{
  "current_password": "CurrentPassword123!",
  "password": "NewSecurePassword123!",
  "password_confirmation": "NewSecurePassword123!"
}
```
- **Response:**
```json
{
  "success": true,
  "data": null,
  "message": "Password updated successfully"
}
```

### 5.4 Guest Check-In (Front Desk)
- **Endpoint:** `POST /owner/reservations/{reference}/check-in`
- **Auth:** Sanctum (`role:owner`)
- **Payload:**
```json
{
  "notes": "Verified Aadhaar ID at front desk"
}
```

### 5.5 Guest Check-Out (Front Desk)
- **Endpoint:** `POST /owner/reservations/{reference}/check-out`
- **Auth:** Sanctum (`role:owner`)
- **Payload:**
```json
{
  "notes": "Room inspected, key card returned"
}
```

---

## 6. Customer Digital KYC & Identity Verification (CG-01)

Machine-readable OpenAPI 3.1 contract: [openapi-v1.yaml](openapi-v1.yaml).

### 6.1 Get Customer KYC Status
- **Endpoint:** `GET /customer/kyc/status`
- **Auth:** Sanctum (`role:customer`)
- **Response:** `{ summary: CustomerKycSummary, attempts: CustomerKycAttempt[] }`

### 6.2 List Operational Verification Methods
- **Endpoint:** `GET /customer/kyc/methods`
- **Auth:** Sanctum (`role:customer`)
- **Behavior:** Returns only genuinely operational verification methods and documents (`digilocker` when configured provider is active, plus `alternative_manual_review` fallback).

### 6.3 Initiate Verification Session
- **Endpoint:** `POST /customer/kyc/sessions`
- **Auth:** Sanctum (`role:customer`, `verified`), rate-limited (`throttle:kyc-initiate`)
- **Payload:**
```json
{
  "verification_method": "digilocker",
  "document_type": "aadhaar",
  "consent_accepted": true,
  "consent_version": "2026.1",
  "privacy_notice_version": "2026.1",
  "return_url": "/properties/example-hostel/reserve",
  "manual_review_note": null
}
```

### 6.4 Poll / Refresh Session Status
- **Endpoint:** `GET /customer/kyc/sessions/{reference}`
- **Auth:** Sanctum (`role:customer`)

### 6.5 Cancel Verification Session
- **Endpoint:** `POST /customer/kyc/sessions/{reference}/cancel`
- **Auth:** Sanctum (`role:customer`)

### 6.6 Withdraw Consent
- **Endpoint:** `POST /customer/kyc/consent/withdraw`
- **Auth:** Sanctum (`role:customer`)
- **Payload:** `{ "reason": "No longer wish to keep identity verification active" }`

### 6.7 Booking & Payment Enforcement (`CUSTOMER_KYC_REQUIRED`)
When `CUSTOMER_KYC_ENABLED=true` and `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=true`, unverified `POST /customer/reservations` and `POST /customer/reservations/{reference}/payment/initiate` return HTTP `422` with:
```json
{
  "success": false,
  "message": "Complete customer identity verification before submitting a new reservation.",
  "code": "CUSTOMER_KYC_REQUIRED",
  "error_code": "CUSTOMER_KYC_REQUIRED",
  "errors": {
    "kyc": ["Complete customer identity verification before submitting a new reservation."],
    "kyc_status": ["not_started"],
    "action_url": ["/identity-verification"]
  }
}
```
Preserved rights: Existing pre-enforcement reservations, reservation cancellation, refunds, customer protection cases, and eligible review submissions are never blocked by KYC enforcement.

### 6.8 Owner Minimized KYC Visibility
`GET /owner/reservations` and `GET /owner/reservations/{reference}` include `customer_kyc` containing only `status`, `status_label`, `status_semantic`, `is_verified`, `verified_at`, and `verification_scope_note` — never masked numbers, raw document identifiers, addresses, dates of birth, or provider payloads.

### 6.9 Decentro Webhook Signature & Verification Appeals (CG-01R)
- **Webhook Signature Verification (`POST /webhooks/identity-verification/decentro_digilocker`):** Expects `X-Signature` containing a **Base64-encoded HMAC-SHA256** digest (`base64_encode(hash_hmac('sha256', $rawBody, $webhookSecret, true))`) over the exact raw JSON body and inspects per-document `documents[]` `fetchStatus`, `isTerminal`, `consentGiven`, and `callback_transaction_id`.
- **Verification Appeals (`POST /customer/support-tickets`):** Customer support ticket categories include `kyc_verification_appeal` (`Identity Verification Appeal / Correction`) for reviewing name mismatches, document mismatches, or failed attempts.




