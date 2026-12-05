# CG-09 — Partner Mobile Operations & Portal Parity

## 1. Partner Property Edit & Verification Contract Alignment (`edit.tsx`, `media.tsx`)
Audit of `apps/mobile/app/(partner)/properties/[id]/edit.tsx` against `OwnerPropertyController` and `PropertyVerificationChecklist` uncovered critical API contract mismatches fixed in CG-09:
- **Verification Document Field Name:** Changed `FormData` key from `'file'` to `'document'` matching `OwnerPropertyController::uploadDocument` (`$request->file('document')`).
- **Verification Document Types & Response Parsing:** Replaced fabricated slugs (`ownership_proof`, `identity_proof`, etc.) with exact `App\Enums\PropertyVerificationDocumentType` cases (`property_address_proof`, `ownership_or_lease_proof`, `property_licence_proof`, `other_supporting_document`) and parsed the backend `{ property_id, documents_complete, checklist }` response shape alongside existing uploaded documents.
- **Property Details Save Contract:** Added required fields (`description`, `contact_person_name`, `contact_phone` 10-digit Indian mobile validation, `contact_email`, required 6-digit `postal_code`) instead of sending unmapped `short_description`.
- **Error Extraction & Copy Cleanup:** Replaced Axios-only `err?.response?.data?.message` catch blocks in `edit.tsx` and `media.tsx` with `ApiError`-aware validation extraction (`errors` / `message`), and corrected duplicate `Status: ... • Status: ...` labels to `Verification: ... • Property: ...`.

## 2. Settlement Pagination & Touch Accessibility
- Added `loadingMore` double-request guard in `apps/mobile/app/(partner)/settlements/index.tsx` and enlarged pagination trigger height cleanly to >=44pt.
- Enlarged touch targets to >=44pt across Partner Dashboard (`notificationBell`), Financial Profile (`editButton`, modal close button), Property Inventory action chips, and Account Switch Role modal close button.

## 3. Web & Mobile Notification Preferences Parity
- Enabled `push_operational` validation and UI toggle persistence on both `Customer\NotificationController` (`resources/js/pages/settings/notifications.tsx`) and `Owner\OwnerNotificationController` (`resources/js/pages/owner/settings/notifications.tsx`).
- Verified `resources/js/pages/owner/notifications/index.tsx` uses strictly neutral operational terminology without booking-approval misrepresentation.
- Added self-service password-confirmed partner account deletion (`OwnerApi.deleteAccount(password)`) in `apps/mobile/app/(partner)/account.tsx` backed by `DELETE /api/v1/owner/account` with history preservation enforcement.
