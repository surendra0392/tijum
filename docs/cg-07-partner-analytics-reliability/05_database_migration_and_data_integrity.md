# CG-07: Database Migration, Schema Design & Data Integrity

## 1. Migration Overview

- **Migration File:** `database/migrations/2026_12_04_180000_add_cg07_reliability_attribution_and_indexes.php`
- **Compatibility:** Forward and rollback tested cleanly on both SQLite in-memory/file test databases and MySQL 8.0 (`tijum_test` fresh migration).

## 2. Schema Changes

### 2.1 `customer_protection_cases` Table
| Column / Index | Definition | Purpose |
|---|---|---|
| `fault_attribution` | `string(32)->default('unassessed')->after('status')` | Separates unassessed disputes from verified partner/customer/platform outcomes (`CaseFaultAttribution`) |
| `fault_verified_by_admin_id` | `foreignId()->nullable()->constrained('admins')->nullOnDelete()` | Audited admin attribution trail |
| `fault_verified_at` | `timestamp()->nullable()` | UTC timestamp of attribution verification |
| `cpc_prop_status_attr_idx` | Composite index `['property_id', 'status', 'fault_attribution']` | Fast property reliability scorecard aggregation |
| `cpc_owner_status_idx` | Composite index `['owner_id', 'status']` | Fast owner portfolio dispute lookups |

### 2.2 `reservation_relocations` Table
| Column / Index | Definition | Purpose |
|---|---|---|
| `fault_attribution` | `string(32)->nullable()->after('status')` | Explicit partner vs non-partner relocation attribution |
| `reloc_source_status_idx` | Composite index `['source_reservation_id', 'status']` | Joins relocations cleanly back to source property/reservation |

## 3. Eloquent Model Integration

- `App\Models\CustomerProtectionCase`: casts `fault_attribution` to `CaseFaultAttribution::class`, casts `fault_verified_at` to immutable datetime, adds `faultVerifiedByAdmin()` relationship.
- `App\Models\ReservationRelocation`: casts `fault_attribution` to `CaseFaultAttribution::class`.
- `App\Models\Property`: adds `protectionCases()` `HasMany` relation for clean eager loading and reliability aggregation.

## 4. Historical Data & Migration Safety

- Existing `customer_protection_cases` rows safely initialize with `fault_attribution = 'unassessed'` and nullable `fault_verified_by_admin_id` / `fault_verified_at`, ensuring historical disputes are never retroactively reclassified as partner failures without explicit admin review.
- `PartnerReliabilityService` guards against nullable `PropertyRatingSummary` queries using null-safe access and separates stays lacking `check_in_verified_at` as legacy unrecorded stays.
