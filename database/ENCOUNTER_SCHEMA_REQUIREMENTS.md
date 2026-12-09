# Canonical Visit Schema Requirements

## Status and scope

This is a proposed design input for review, not a final import schema or
migration approval. No SQL was executed and no database was accessed. The
architecture decisions in [ENCOUNTER_DECISIONS.md](./ENCOUNTER_DECISIONS.md)
are proposed baselines; current code has not been changed.

Historical type evidence comes from commit
`11a730859d043e7b2c21b247e367f0b83cd2a6e2`. It does not prove the live cPanel
schema. Current module migrations show application expectations but sometimes
conflict with historical parent widths.

## `visits` design requirements

| Column | Proposed requirement | Evidence / certainty |
|---|---|---|
| `id` | Primary key, `BIGINT UNSIGNED AUTO_INCREMENT` | **Verified historically** in base DDL. Confirm target DDL before FK work. |
| `patient_id` | `BIGINT UNSIGNED NOT NULL` | **Verified historically** and supported by current visit writes/queries. Patient is mandatory. |
| `visit_type` | Non-null value supporting `outpatient`, `inpatient`, `emergency`, `follow-up`, and `admitted` | **Verified by current validation**; historical DDL uses an enum. Preserve exact spellings if an enum is chosen. |
| `visit_date` | `DATE NOT NULL` | **Verified historically** and used by current create/update/list APIs. |
| `chief_complaint`, `history_of_present_illness`, `physical_examination`, `diagnosis`, `notes` | Nullable text fields | **Verified historically** and by current APIs. |
| `vital_signs` | Nullable text-capable legacy JSON field, readable but no longer the writer for new measurements | **Strongly inferred** from current PHP JSON encoding/decoding; historical base type is not established. `LONGTEXT` is a compatibility candidate, not an already verified definition. |
| `clinical_context` | Nullable text-capable serialized JSON field | **Verified by current migration** `visits/history-centralization-migration.sql`; stores serialized data. |
| `created_by` | Nullable `BIGINT UNSIGNED`, user identity | **Verified historically**; FK historically points to `users.id`. Not a doctor profile ID. |
| `responsible_doctor_profile_id` | Nullable `BIGINT UNSIGNED`, profile identity | **Verified by current attribution migration/API**; distinct from `created_by`. Current migration does not declare an FK. |
| `created_at`, `updated_at` | Datetime/timestamp columns consistent with historical base DDL and current API behavior | **Verified historically** at column level; confirm exact current target defaults. |
| `appointment_id` | Proposed nullable `BIGINT UNSIGNED`, non-unique index | **Proposed, not currently present**. Matches historical appointment PK type. No uniqueness/cardinality evidence exists. Add only after approval and target-schema verification. |
| `deleted_at` | Proposed nullable `DATETIME` | **Proposed soft-delete marker**, based on existing note/patient conventions. Not implemented for visits. |
| `deleted_by_user_id` | Proposed nullable `BIGINT UNSIGNED` | **Proposed actor metadata**, intended to identify `users.id`; validate target key type before FK. |
| `deletion_reason` | Proposed nullable `TEXT` | **Proposed** from existing patient archive reason pattern; no current visit reason field. |

Do not add an unverified visit `status` field merely to satisfy the legacy
React `Encounter` DTO. Do not introduce a second encounter master.

## Child relationships

All actual `visit_id` references to `visits.id` must match parent width and
signedness. Nullability below reflects observed workflows, not a final schema
approval.

| Child table / column | Nullability | Evidence and design status |
|---|---|---|
| `clinical_notes.visit_id` | Nullable | Historical DDL declares a visit FK. Notes API permits admission-only notes. Current `DailyProgressNote` sends null. Validate visit/patient ownership on non-null values. |
| `vital_signs.visit_id` | Nullable | Historical DDL declares a visit FK; current API accepts either `visit_id` or `visitId`. Not all observations belong to a visit. |
| `prescriptions.visit_id` | Nullable | Historical DDL declares a visit FK; current create/update validates visit patient ownership. |
| `investigations.visit_id` | Nullable | Historical DDL declares a visit FK; current create endpoint stores it but does not validate visit/patient match. |
| `medication_administrations.visit_id` | Nullable | Current migration declares `INT UNSIGNED`; parent is historically `BIGINT UNSIGNED`. Must be reconciled before an FK. |
| `patient_medical_history.encounter_id` | Existing optional `INT UNSIGNED`; final disposition unknown | Do not replace with `visit_id` unless the identifier namespace is verified. Current API does not validate it. |
| `patient_referrals.encounter_id` | Existing optional `INT UNSIGNED`; final disposition unknown | Current endpoint conditionally checks a physical `encounters` table. No visit FK or namespace proof. |
| `procedure_orders.encounter_id` | Existing optional `INT UNSIGNED`; final disposition unknown | Same unresolved namespace; no visit FK or current UI producer found. |
| `investigations.encounter_id` | Existing optional `INT UNSIGNED`; final disposition unknown | Coexists with a separate historical `visit_id`; do not merge without provenance. |

For any child with both `patient_id` and `visit_id`, API validation should
confirm the visit exists and belongs to that patient. A database FK does not
replace authorization or patient-scope checks.

## Appointment linkage

- Current appointment APIs do not create or reference a visit.
- Proposed `visits.appointment_id` is nullable because walk-in/emergency visits
  have no appointment.
- Do not add a unique constraint: repository evidence does not establish
  whether one appointment can produce multiple visits.
- Before adding an FK, confirm actual `appointments.id` type/signedness in the
  target structure. Historical parent type is `BIGINT UNSIGNED`.
- Validate that the selected appointment belongs to the visit patient and
  define eligible statuses before accepting a link.
- Existing appointment `doctor_profile_id` and visit
  `responsible_doctor_profile_id` identify `doctor_profiles.id`; legacy
  `doctor_id` and visit `created_by` can identify `users.id`.

## Soft-delete and deletion-request design

### Proposed visit tombstone fields

- `deleted_at DATETIME NULL`
- `deleted_by_user_id BIGINT UNSIGNED NULL`
- `deletion_reason TEXT NULL`

`deleted_at IS NULL` can represent active/non-deleted status; a separate
`visits.status` column is not required merely to indicate deletion. Index
choices must follow the actual visit-list filters.

### Conditional approval workflow

If review/approval is required, a separate durable request record is safer than
using an audit log as the sole workflow state. A candidate
`visit_deletion_requests` table would use:

- `id BIGINT UNSIGNED` primary key;
- `visit_id BIGINT UNSIGNED NOT NULL`;
- `patient_id BIGINT UNSIGNED NOT NULL`;
- `requested_by_user_id BIGINT UNSIGNED NOT NULL`;
- `reason TEXT NOT NULL`;
- `status` (`pending`, `approved`, `denied`, `cancelled`) using a
  MariaDB-compatible string/enum choice after policy approval;
- nullable `reviewed_by_user_id BIGINT UNSIGNED`, `reviewed_at DATETIME`, and
  `review_reason TEXT`;
- created/updated timestamps and indexes for `(visit_id, status)` and
  `(status, created_at)`.

This table and its FK/delete behavior are **unverified and optional** until
the approval policy is approved. A request may not be self-approved. The
workflow must preserve request/audit records through visit restoration.

Neither visit tombstoning nor request approval may cascade-delete notes,
prescriptions, investigations, or vital signs. Historical child FK
`ON DELETE SET NULL` actions describe physical deletion behavior, not the
proposed soft-delete operation.

## Admission, bed, finance, and identity relationships

- `patients.id` is historically `BIGINT UNSIGNED`; main patient-related core
  tables use the same parent type.
- `admissions.id` is historically `BIGINT UNSIGNED`. Current optional
  `admission_id` columns in notes, vitals, prescriptions, investigations,
  procedure orders, and medication administration include `INT UNSIGNED`
  definitions. Do not add FKs until these mismatches are resolved against
  actual target DDL.
- `ward_rounds.admission_id` is declared `BIGINT UNSIGNED` in
  `ward-round/001_ward_round.sql`; its save API validates the admission and
  patient relationship. The DDL does not establish an FK.
- Admissions store ward/bed-number strings; assignment updates `beds` using a
  bed ID, but no `admissions.bed_id` FK is evidenced. Do not invent one here.
- Historical `invoices.id` and `payments.id` are `BIGINT UNSIGNED`.
  Historical invoice items/payment-invoice junctions use matching bigints and
  explicit FKs. Current appointment/procedure/investigation financial
  connector columns include `INT UNSIGNED`; reconcile before constraints.
- `users.id` and `doctor_profiles.id` are separate identity namespaces even
  where both are `BIGINT UNSIGNED`. Keep `created_by` on user identity and
  responsible/ordering doctor profile columns on profile identity.

## Index requirements

Historical indexes include visit lookups by `patient_id`, `visit_date`,
`visit_type`, and `created_by`, plus child `visit_id` indexes. Confirm actual
target indexes to avoid duplicates.

Proposed candidates, subject to query-plan review:

- non-unique index on `visits.appointment_id`;
- visit-list index supporting patient/date and active-row filtering;
- index on `deleted_by_user_id` only if audit queries use it;
- indexes on deletion requests by `(visit_id, status)` and `(status,
  created_at)` only if that optional workflow is approved.

Do not add a unique constraint to `appointment_id` or child `visit_id` without
cardinality evidence. Multiple notes, prescriptions, investigations, and
observations may legitimately relate to a visit.

## Fresh-schema and compatibility gates

- No `encounters` table.
- Do not create a `visits` relationship from unknown `encounter_id` values.
  Whether to retain a legacy column in the fresh schema is unresolved because
  current API endpoints write it but its namespace and external callers are
  unknown. Resolve this before final schema generation.
- No imported or fabricated patients, users, doctors, appointments, visits,
  clinical records, or financial rows.
- No default administrator credentials.
- Keep historical `visits.vital_signs` readable, but new observations must
  have one structured source of truth after the approved transition.
- Do not use MySQL-only features that have not been verified against the
  target MariaDB version.
- Do not disable FK checks to mask dependency or type errors.
- Do not produce or approve `initial_schema.sql` from this document alone.
