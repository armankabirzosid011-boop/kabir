# Core Schema Compatibility Matrix

## Scope and evidence

This report compares the historical DDL in commit
`11a730859d043e7b2c21b247e367f0b83cd2a6e2` with the current PHP API,
database migrations, and relevant React request shapes. It is not evidence of
the current cPanel database structure. No database connection or SQL import was
performed.

The historical base schema is in `server-data/migrations/001_schema.sql`;
patient and content-admin authentication tables are in
`003_auth_conversion.sql`; `admin_sessions` is in
`004_staff_registration_fixes.sql`. The historical migration directory has no
DDL that defines `visits.vital_signs`, `investigations.result`,
`investigations.result_date`, or `payments.status`. `001_schema.sql` does define
a separate normalized `vital_signs` table.

Compatibility labels apply to the historical DDL versus current application
behavior, not to the unknown live database:

- **VERIFIED** — historical definition supports the current observed use.
- **VERIFIED WITH REQUIRED CHANGE** — the base is usable after explicitly
  identified additions or type/domain decisions.
- **CONFLICT** — historical constraints or types contradict current writes.
- **UNKNOWN** — source code establishes use but does not establish an exact
  SQL definition or relationship.

## Summary

| Core table | Compatibility | Risk | Main issue |
|---|---|---:|---|
| `users` | CONFLICT | High | Historical role enum omits current roles; registration fields were added later. |
| `patients` | VERIFIED WITH REQUIRED CHANGE | High | Archive fields are later additions; global phone uniqueness is not consistently enforced by DDL. |
| `patient_login` | VERIFIED | High | Historical columns and unique patient/phone keys match current portal workflows. |
| `appointments` | CONFLICT | High | Current statuses exceed the historical enum; profile identity and financial fields were added later. |
| `visits` | UNKNOWN | High | Current code writes inline JSON `vital_signs`, but no DDL defines its storage type. |
| `clinical_notes` | CONFLICT | Critical | Current note types and lifecycle fields exceed the historical definition; some added IDs are narrower. |
| `admissions` | VERIFIED WITH REQUIRED CHANGE | High | Current doctor-profile attribution is additive; some adjacent references use `INT UNSIGNED`. |
| `prescriptions` | CONFLICT | Critical | Current workflow statuses exceed the historical enum; newer relationship IDs are narrower than parents. |
| `investigations` | CONFLICT | High | Current statuses exceed the historical enum; scalar result fields have no DDL definition. |
| `invoices` | CONFLICT | Critical | Historical `due_amount` is generated, but current code inserts and updates it; status vocabulary differs. |
| `payments` | CONFLICT | Critical | Historical DDL has no `status`; current payment types and methods exceed its enums. |
| `beds` | VERIFIED | High | Historical fields and enumerated bed states match current bed workflows; admission linkage is application-level. |

No table in this matrix is verified against the deployed cPanel database.

## Table-by-table matrix

### `users` — CONFLICT

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Identity and credentials | `id BIGINT UNSIGNED` PK; unique `email VARCHAR(255)`; `password_hash VARCHAR(255)`; name/profile fields; `is_active`; login and timestamps. | Login selects these fields and verifies hashes with `password_verify`; registration hashes with `password_hash`. Preserve the historical identity width and unique email. | Historical `001_schema.sql:15-39`; `auth/login.php:43-53`; `auth/register.php:94-103,155-164`. |
| `role` | ENUM contains 13 historical roles, including `admin`, doctor ranks, nurse, staff, and reception. | Registration accepts 15 staff roles; `pharmacist`, `laboratory_staff`, and `accountant` are absent from the historical enum. Authorization also reads the legacy role string. A fresh definition must accept all current role values; `VARCHAR(64)` is a practical recommendation, not an existing verified definition. | Historical `001_schema.sql:21-24`; `helpers.php:360-377`; `auth/policy.php:4-10,47-70`. |
| Staff lifecycle | Not present in the base DDL. | Required: `registration_status` with approved/pending/rejected/suspended/deactivated; `approved_by BIGINT UNSIGNED`, `approved_at`, and `rejection_reason`; current create/approve/login routes use these fields. `ensureUsersSchema()` declares types for these fields, but does not widen `role`. | `helpers.php:305-349`; `auth/register.php:87-109,159-160`; `auth/approve.php:24-40`; `auth/login.php:43,70-83`. |
| Additional registration profile | Not present in the base DDL. | `designation`, `degree`, and `hospital_name` are written during registration; preserve the types supplied by `ensureUsersSchema()` unless application validation changes. | `helpers.php:307-313`; `auth/register.php:159-160`. |
| RBAC | Historical design uses `users.role`. | Current authorization uses both the role string and normalized grants (`admin_roles`, `admin_permissions`, `user_roles`, `admin_role_permissions`, `user_permission_overrides`). Keep both models for compatibility; the RBAC tables do not replace `users.role`. | `auth/middleware.php:242-279`; `auth/002_central_rbac.sql:4-23,78-79`; `auth/reassign_role.php:57-68`. |

### `patients` — VERIFIED WITH REQUIRED CHANGE

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Patient identity and demographics | `id BIGINT UNSIGNED` PK; unique `register_number VARCHAR(50)`; names, date of birth, gender enum, phone/email/address, blood group, weight/height, allergies/chronic-conditions JSON, history, patient type, photo, status, registration flag, creator, timestamps. `created_by` references `users(id)` with `ON DELETE SET NULL`. | Current create/update/list workflows use registration number, name, demographic/contact/profile, type, status and registration fields. Preserve the unique registration number and parent-compatible ID types. | Historical `001_schema.sql:75-106`; `patients/create.php:69-74,110-140`; `patients/update.php:49-69,148`. |
| Phone uniqueness | `phone` has a non-unique index only. | `patients/create.php` rejects an existing phone at application level, but there is no unique key; the update path does not show the same duplicate check. Do not silently add a unique key until the policy decision in `SCHEMA_DECISIONS_REQUIRED.md` is made. | Historical `001_schema.sql:82,100`; `patients/create.php:69-75`; `patients/update.php:148`. |
| Archive lifecycle | Not in historical DDL. | Required current additions: `archived_at DATETIME`, `archived_by_user_id INT UNSIGNED`, `archive_reason TEXT`, `archive_status VARCHAR(32) DEFAULT 'active'`. The actor column is narrower than `users.id BIGINT UNSIGNED`; widen before adding a foreign key or assuming full ID range. | `patients/overview-migration.sql:1-5`; `patients/delete.php:43-57`; `patients/list.php:33-35`. |

### `patient_login` — VERIFIED

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Account and approval | `id BIGINT UNSIGNED` PK; unique `patient_id BIGINT UNSIGNED` FK to `patients(id)`; unique `phone VARCHAR(50)`; `password_hash VARCHAR(255)`; name snapshots; pending/approved/rejected status; login/approval timestamps; nullable `approved_by BIGINT UNSIGNED` FK to `users(id)`. | Registration, approval/rejection and login use these fields and statuses. Password creation and verification use PHP's password hashing functions. The unique account-per-patient and unique login-phone constraints match current checks. | Historical `003_auth_conversion.sql:28-45`; `auth/patients/register.php:48-145`; `auth/patients/approve.php:36-59`; `auth/patients/login.php:19-25`. |
| Sessions | Separate `patient_sessions` table has a patient-login FK; it is not part of `patient_login`. | Keep it: patient login creates and middleware verifies this legacy session table. Current central session registration is additional, not a replacement. | Historical `003_auth_conversion.sql:50-63`; `auth/middleware.php:61-117,729-764`. |

### `appointments` — CONFLICT

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Base identity and ownership | `id BIGINT UNSIGNED` PK; nullable patient and doctor IDs (both `BIGINT UNSIGNED`); patient name/phone snapshots; date/time; serial; type/status enums; complaint/notes/public flag; creator and timestamps. Explicit FKs: patient to `patients`, doctor and creator to `users`, all `ON DELETE SET NULL`. | Preserve `doctor_id` as the legacy `users.id` relation. Current SQL still joins it to `users`. | Historical `001_schema.sql:200-226`; `appointments/list.php:98`; `appointments/get.php:30`. |
| `status` and `type` | Status enum: scheduled, confirmed, checked_in, in_progress, completed, cancelled, no_show. Type enum: regular, emergency, follow-up, consultation. | Current initial statuses also include requested, pending_confirmation, and waiting; update validation additionally accepts rejected and rescheduled. Those writes fail against the historical enum. Current type is supplied through the central service and fee configuration; do not assume the historical enum covers every configured value. Widen status to a string domain compatible with current values; verify type domain before fixing its final type. | `appointment_central_service.php:266-280,521-558`; `appointments/update.php:145-188`; historical `001_schema.sql:209-212`. |
| Doctor identity | Historical `doctor_id` references `users.id`; no `doctor_profile_id`. | Current canonical identity is `doctor_profiles.id`, stored in added `doctor_profile_id BIGINT UNSIGNED`. The API helper documents profile ID as canonical `doctor_id`, while DB `appointments.doctor_id` remains user ID. Never copy or reinterpret one identifier as the other. The migration adds an index, not an FK. | `doctor_identity.php:1-5,161-175`; `appointment_central_service.php:539-583`; `doctor-profiles/004_central_clinical_doctor_identity.sql:5-16`. |
| Booking fields | Not in historical DDL. | Current additions: `request_number VARCHAR(32)` unique; `booking_source VARCHAR(32)`; `chamber_id BIGINT UNSIGNED`, `chamber_name VARCHAR(255)`, `cancellation_reason VARCHAR(500)`, `confirmed_at`, `cancelled_at`, `idempotency_key VARCHAR(128)` unique, and financial snapshot/category/config/currency fields. Include relevant current fields and indexes in a fresh schema. | `appointments/011_central_appointment_system.sql:5-14`; `appointments/012_appointment_scheduling.sql:4-10`; `appointments/payment-migration.sql:26-66`. |
| Supporting IDs | Historical appointment ID is `BIGINT UNSIGNED`. | `appointment_financial_links.appointment_id` and `invoice_id` are declared `INT UNSIGNED`, while parent IDs are historical `BIGINT UNSIGNED`; the current migration does not declare FKs. Reconcile widths before adding constraints. | `appointments/payment-migration.sql:26-42`; historical `001_schema.sql:200-201,359-362`. |

### `visits` — UNKNOWN

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Visit identity and narrative | `id BIGINT UNSIGNED` PK; `patient_id BIGINT UNSIGNED` FK to patients; visit type enum; date; complaint, HPI, exam, diagnosis, notes; `created_by BIGINT UNSIGNED` FK to users; timestamps. | Current create/update/list/get endpoints use the historical narrative fields and patient/user ownership. | Historical `001_schema.sql:127-146`; `visits/create.php:50-69`; `visits/update.php:33-61`. |
| Inline `vital_signs` | No such column in the historical `visits` table. | Current visit endpoints JSON-encode the React `vitalSigns` object, store it in `visits.vital_signs`, and decode it on reads. The application establishes serialized JSON text but not an exact SQL type. Recommend `LONGTEXT NULL`, consistent with the separate `clinical_context LONGTEXT` migration; type remains **UNKNOWN** until accepted for the fresh schema. | `visits/create.php:50-69,89-91`; `visits/update.php:33-71`; React `services/visits.ts:21,36,46,83,103`; `visits/history-centralization-migration.sql:29`. |
| Context and attribution | Not in historical DDL. | `clinical_context LONGTEXT` is added separately; `responsible_doctor_profile_id BIGINT UNSIGNED` is also current and refers to a doctor profile, not a user. | `visits/history-centralization-migration.sql:29`; `doctor-profiles/005_clinical_attribution.sql:12-16,64`. |
| Separate observations | Historical DDL defines a separate normalized `vital_signs` table with patient, optional visit, numeric observations, recorded user/time and explicit FKs. Current vitals endpoints still use it. It is not an alternative definition of `visits.vital_signs`. | Keep both models if retaining current functionality; do not migrate or alias values between them without a data-policy decision. | Historical `001_schema.sql:232-257`; current `vitals/create.php:74-90`; `patients/overview.php:36`; `visits/create.php:50-69`. |

### `clinical_notes` — CONFLICT

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Base note fields | `id BIGINT UNSIGNED` PK; patient and optional visit IDs are `BIGINT UNSIGNED`; note type enum (`soap`, `progress`, `consultation`, `discharge_summary`, `daily_note`); SOAP text; creator `BIGINT UNSIGNED`; timestamps; explicit patient/visit/user FKs. | Current notes use these narrative fields but also require note dates, lifecycle state, admission linkage, signing, authorship, deletion and amendment fields. | Historical `001_schema.sql:263-283`; `clinical/notes-create.php:70-82`; `clinical/progress-create.php:37-48`. |
| Note type and lifecycle | Historical enum excludes current `daily_progress` and other workflow values. It has no `note_date`, `state`, `admission_id`, `finalized_*`, `deleted_*`, `author_role`, `original_note_id`, `amended_*`, `patient_visible`, or `signed_*`. | Current daily-note create/update paths write those fields. Convert the type to a sufficiently wide string (migration uses `VARCHAR(64)` for revision note types) and include the lifecycle columns. | `clinical/notes-create.php:17,36-82`; `clinical/daily-progress-migration.sql:1-15,18-35`. |
| Added IDs and revision table | Not in historical DDL. | The migration declares `admission_id`, `finalized_by`, `deleted_by`, `original_note_id`, `signed_by` and revision `clinical_note_id` / `actor_user_id` as `INT UNSIGNED`, although parent/core IDs are `BIGINT UNSIGNED`. No FK is declared in that migration. Reconcile all widths before adding FKs. | `clinical/daily-progress-migration.sql:1-35`; historical `001_schema.sql:263-283,435-456`. |
| Legacy importer conflict | Historical note table has no `doctor_id` or `content` columns. | `migrate.php` contains an importer that inserts `patient_id, doctor_id, note_type, content, created_at` into `clinical_notes`; that shape conflicts with both the historical DDL and current SOAP model unless the importer is operating on a different legacy source/target state. Do not treat it as an initial-table definition. | `migrate.php:381-389`; historical `001_schema.sql:263-283`. |

### `admissions` — VERIFIED WITH REQUIRED CHANGE

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Admission record | `id BIGINT UNSIGNED` PK; `patient_id BIGINT UNSIGNED`; admission/discharge datetimes; ward, bed number, department; `admitting_doctor BIGINT UNSIGNED`; diagnosis and discharge text; admitted/discharged/transferred enum; creator; timestamps. Explicit patient/user FKs. | Current create/list/discharge/transfer paths use these fields. Historical status values cover observed writes (`admitted`, `discharged`); `cancelled` appears in an exclusion predicate, but no current admission endpoint found here writes it. | Historical `001_schema.sql:435-456`; `admissions/create.php:77-105`; `admissions/discharge.php:34-46`; `beds/transfer.php:23-60`. |
| Profile attribution | Not in historical DDL. | Current `responsible_doctor_profile_id BIGINT UNSIGNED` links at application level to `doctor_profiles.id`; preserve separately from `admitting_doctor`, which remains a user ID. | `doctor-profiles/005_clinical_attribution.sql:17-18,55-66`; `admissions/create.php:50-104`. |
| Bed relationship | Admission has ward and bed number strings; there is no explicit FK from admission to a bed row. | Current assignment/transfer endpoints update `beds` and admission fields separately. Treat that as an application-level relationship, not a declared FK. | `admissions/create.php:77-111`; `beds/assign.php:39-42`; historical `001_schema.sql:435-456,682-696`. |

### `prescriptions` — CONFLICT

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Base prescription | `id BIGINT UNSIGNED` PK; patient required and visit optional, both `BIGINT UNSIGNED`; date, diagnosis, notes; status enum active/completed/cancelled; `created_by BIGINT UNSIGNED`; timestamps; explicit patient/visit/user FKs. | Current create/list/get/action paths use the base identity and narrative but use workflow statuses not supported by the historical enum. | Historical `001_schema.sql:152-170`; `prescriptions/create.php:108-149`; `prescriptions/action.php:54-101,131-174`. |
| Status and workflow | Historical enum lacks draft, pending_approval, approved, changes_requested, issued, and superseded. | Current migration's intended `VARCHAR(32)` status supports current workflow. Fresh definition must use a string domain and preserve all current states. | `prescriptions/migration.sql:33-60`; `prescriptions/create.php:46-83`; `prescriptions/action.php:54-101,131-225`. |
| Additional columns | No historical appointment/admission links, draft owner, approval/rejection/signature/cancellation metadata, amendment/supersession references, validity/follow-up, advice, clinical notes, or reference number. | Current migration defines these columns; retain them and the prescribing/signing doctor profile attribution columns. | `prescriptions/migration.sql:33-60`; `doctor-profiles/005_clinical_attribution.sql:5-6`; `prescriptions/create.php:108-169`. |
| Relationship widths | Historical core parent IDs are `BIGINT UNSIGNED`. | The prescription migration declares `appointment_id`, `admission_id`, user IDs and some self-references as `INT UNSIGNED`; `prescription_events.prescription_id` also uses `INT UNSIGNED`. These cannot be made matching FKs to the historical BIGINT parents without changing widths. | `prescriptions/migration.sql:35-60,123-136`; historical `001_schema.sql:152-170,200-226,435-456`. |

### `investigations` — CONFLICT

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Base order | `id BIGINT UNSIGNED` PK; patient required and visit optional (`BIGINT UNSIGNED`); test name/category/instructions; status enum ordered/sample_collected/in_progress/completed/cancelled; ordering user; order/completion times, notes and timestamps; explicit patient/visit/user FKs. | Current order/collection/release paths use a broader lifecycle and additional result/billing metadata. | Historical `001_schema.sql:289-309`; `investigations/create.php:93-127`; `investigations/action.php:33-109`. |
| Status | Historical enum does not include awaiting_payment, payment_confirmed, sample_pending, sample_rejected, processing, result_entered, awaiting_verification, verified, released, or pending. | Current status validation and transitions require these values. Use a string domain large enough for current states; the required current vocabulary is explicit. | `investigations/update-status.php:8-50`; `investigations/action.php:52-109`. |
| Scalar result fields | No `result` or `result_date` in historical DDL or the searched historical migrations. | `update-result.php` casts result to string and writes `result` and a supplied or `Y-m-d H:i:s` `result_date`. Suggested `result TEXT NULL`, `result_date DATETIME NULL`; exact SQL types remain **UNKNOWN** because no DDL establishes them. Preserve the separate structured results/version tables too. | `investigations/update-result.php:11-12,52-59,64-98`; React `services/investigations.ts:24,126-130`; historical `001_schema.sql:289-331`. |
| Other current fields and IDs | Not in historical base. | Current migration adds source, priority, cancellation, price/payment status, invoice, result-entry/verification/release columns; many user/invoice references are `INT UNSIGNED` while core user/invoice IDs are `BIGINT UNSIGNED`. Resolve before declaring FKs. | `investigations/migrate.php:135-159`; `investigations/migration.sql:58-96`; historical `001_schema.sql:289-309,337-380`. |

### `invoices` — CONFLICT

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Base invoice | `id BIGINT UNSIGNED` PK; patient `BIGINT UNSIGNED` FK; unique invoice number; invoice date; subtotal/discount/tax/total/paid amount decimals; status enum draft/issued/paid/partial/cancelled/refunded; creator and timestamps. | Current code uses unique invoice numbers, dates, totals, paid amount, status and creator. | Historical `001_schema.sql:359-380`; `invoices/create.php:58-82`. |
| `due_amount` | Generated stored column `total - paid_amount`. | Current invoice creation explicitly inserts it and allocation/refund flows update it. Historical generated form will reject writes. Current financial migration's target is writable `DECIMAL(12,2) NOT NULL DEFAULT 0.00`; use a normal column, not generated. | Historical `001_schema.sql:367-370`; `financial/migrate.php:90-103`; `invoices/create.php:58-80`; `payments/allocate.php:66`. |
| Status and additions | Historical status includes `partial`, not `partially_paid`; no due date/currency/source metadata. | Current billing writes `partially_paid`, plus issued/paid/cancelled/refunded. Current migration adds `due_date DATE`, currency, paid/due decimals, `source_module`, `source_record_id INT UNSIGNED`, and invoice-number unique index. Widen status to support current terms; reconcile the source-record width with its referenced module. | `payments/refund.php:84-91`; `financial/migrate.php:90-103,126-130`; `appointments/payment.php:481-486`. |

### `payments` — CONFLICT

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Base payment | `id BIGINT UNSIGNED` PK; nullable patient `BIGINT UNSIGNED`; payment type and method enums; amount/discount; generated `net_amount`; reference/date/notes; nullable receiver `BIGINT UNSIGNED`; timestamps; explicit patient/user FKs. | Current writes still use amount, discount, references, date, notes and receiver; generated `net_amount` is not directly written by the inspected paths. | Historical `001_schema.sql:337-357`; `payments/create.php:61-88`. |
| Type and method | Historical types: appointment/procedure/investigation/consultation/admission/other. Methods: cash/card/mobile_banking/bank_transfer/insurance/other. | Current type defaults/include `manual` and `advance`; current method validation accepts `bkash` and `nagad` instead of `mobile_banking`. Historical enums reject these current values. Use string columns compatible with the validated/current type vocabulary. | `payments/create.php:32-39,61-88`; `financial/other-payments.php:34,159-189,282-288`. |
| `status` | Absent from historical DDL. | Current payment inserts `completed`; refund workflow writes `partially_refunded`; reports filter these values. `financial/migrate.php` does not add `payments.status`. Suggested `VARCHAR(32)`; exact DDL type/default is **UNKNOWN**. | `payments/create.php:61-88`; `payments/refund.php:71-75`; `payments/total-income.php:27,105`; `financial/migrate.php:82-94`. |
| Current payment metadata | Not in historical DDL. | Current migration adds transaction/external reference, source, currency, unallocated amount and idempotency key, plus unique indexes on idempotency key and transaction reference. Keep these fields; do not assume this migration repairs missing `status` or widens old enums. | `financial/migrate.php:82-94,117-123`; `financial/migration.sql:119-189`. |

### `beds` — VERIFIED

| Column/group | Historical definition | Current use / required definition | Evidence and action |
|---|---|---|---|
| Bed inventory | `id BIGINT UNSIGNED` PK; ward and bed number; bed type enum general/semi_private/private/icu/ccu/hdu; status enum available/occupied/reserved/maintenance/cleaning; nullable `current_patient_id BIGINT UNSIGNED` FK to patients (`ON DELETE SET NULL`); notes/timestamps; unique `(ward, bed_number)` and status/ward indexes. | Current create/list/assign/release/transfer paths use these fields and statuses. Preserve the ward+bed uniqueness and patient FK. | Historical `001_schema.sql:682-696`; `beds/create.php:17-22`; `beds/list.php:20-21`; `beds/assign.php:39-42`; `beds/transfer.php:47-60`. |
| Admission linkage | No admission FK or `admission_id` in `beds`. | Current workflows coordinate `admissions` and `beds` by patient, ward, and bed-number updates. This is application-level linkage; do not invent a foreign key. | `admissions/create.php:77-111`; `beds/assign.php:39-42`; historical `001_schema.sql:435-456,682-696`. |

## Historical core column inventory

The following inventory records the historical column names and declared
types. Retain the historical type/default for columns not identified as
conflicting above; current-only columns and required changes are in the
table-by-table matrix. `AUTO_INCREMENT PRIMARY KEY` is abbreviated `AI PK`.

| Table | Historical columns and types |
|---|---|
| `users` | `id BIGINT UNSIGNED AI PK`; `email VARCHAR(255) NOT NULL UNIQUE`; `password_hash VARCHAR(255) NOT NULL`; `full_name VARCHAR(255) NOT NULL`; `name_bn VARCHAR(255) NULL`; `role ENUM('admin','consultant_doctor','medical_officer','intern_doctor','nurse','staff','reception','doctor','assistant_registrar','registrar','assistant_professor','associate_professor','professor') NOT NULL`; `specialization VARCHAR(255) NULL`; `phone VARCHAR(50) NULL`; `address TEXT NULL`; `photo_url VARCHAR(500) NULL`; `signature_url VARCHAR(500) NULL`; `bmdc_registration VARCHAR(100) NULL`; `is_active TINYINT(1) NOT NULL DEFAULT 1`; `email_verified_at TIMESTAMP NULL`; `last_login_at TIMESTAMP NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `patients` | `id BIGINT UNSIGNED AI PK`; `register_number VARCHAR(50) NOT NULL UNIQUE`; `full_name VARCHAR(255) NOT NULL`; `name_bn VARCHAR(255) NULL`; `date_of_birth DATE NULL`; `gender ENUM('male','female','other') NOT NULL DEFAULT 'male'`; `phone VARCHAR(50) NULL`; `email VARCHAR(255) NULL`; `address TEXT NULL`; `blood_group VARCHAR(10) NULL`; `weight DECIMAL(5,2) NULL`; `height DECIMAL(5,2) NULL`; `allergies JSON NULL`; `chronic_conditions JSON NULL`; `past_surgical_history TEXT NULL`; `patient_type ENUM('outdoor','indoor','emergency','admitted') NOT NULL DEFAULT 'outdoor'`; `photo_url VARCHAR(500) NULL`; `status ENUM('Active','Inactive','Deceased') NOT NULL DEFAULT 'Active'`; `registration_complete TINYINT(1) NOT NULL DEFAULT 0`; `created_by BIGINT UNSIGNED NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `patient_login` | `id BIGINT UNSIGNED AI PK`; `patient_id BIGINT UNSIGNED NOT NULL UNIQUE`; `phone VARCHAR(50) NOT NULL UNIQUE`; `password_hash VARCHAR(255) NOT NULL`; `full_name VARCHAR(255) NULL`; `name_bn VARCHAR(255) NULL`; `status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'`; `last_login_at TIMESTAMP NULL`; `approved_by BIGINT UNSIGNED NULL`; `approved_at TIMESTAMP NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `appointments` | `id BIGINT UNSIGNED AI PK`; `patient_id BIGINT UNSIGNED NULL`; `patient_name VARCHAR(255) NULL`; `patient_phone VARCHAR(50) NULL`; `doctor_id BIGINT UNSIGNED NULL`; `appointment_date DATE NOT NULL`; `appointment_time TIME NULL`; `serial_number INT NULL`; `type ENUM('regular','emergency','follow-up','consultation') NOT NULL DEFAULT 'regular'`; `status ENUM('scheduled','confirmed','checked_in','in_progress','completed','cancelled','no_show') NOT NULL DEFAULT 'scheduled'`; `chief_complaint TEXT NULL`; `notes TEXT NULL`; `is_public_request TINYINT(1) NOT NULL DEFAULT 0`; `created_by BIGINT UNSIGNED NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `visits` | `id BIGINT UNSIGNED AI PK`; `patient_id BIGINT UNSIGNED NOT NULL`; `visit_type ENUM('outpatient','inpatient','emergency','follow-up','admitted') NOT NULL DEFAULT 'outpatient'`; `visit_date DATE NOT NULL`; `chief_complaint TEXT NULL`; `history_of_present_illness TEXT NULL`; `physical_examination TEXT NULL`; `diagnosis TEXT NULL`; `notes TEXT NULL`; `created_by BIGINT UNSIGNED NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `clinical_notes` | `id BIGINT UNSIGNED AI PK`; `patient_id BIGINT UNSIGNED NOT NULL`; `visit_id BIGINT UNSIGNED NULL`; `note_type ENUM('soap','progress','consultation','discharge_summary','daily_note') NOT NULL DEFAULT 'soap'`; `subjective TEXT NULL`; `objective TEXT NULL`; `assessment TEXT NULL`; `plan TEXT NULL`; `additional_notes TEXT NULL`; `created_by BIGINT UNSIGNED NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `admissions` | `id BIGINT UNSIGNED AI PK`; `patient_id BIGINT UNSIGNED NOT NULL`; `admission_date DATETIME NOT NULL`; `discharge_date DATETIME NULL`; `ward VARCHAR(100) NULL`; `bed_number VARCHAR(50) NULL`; `department VARCHAR(100) NULL`; `admitting_doctor BIGINT UNSIGNED NULL`; `diagnosis_at_admission TEXT NULL`; `discharge_summary TEXT NULL`; `status ENUM('admitted','discharged','transferred') NOT NULL DEFAULT 'admitted'`; `created_by BIGINT UNSIGNED NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `prescriptions` | `id BIGINT UNSIGNED AI PK`; `patient_id BIGINT UNSIGNED NOT NULL`; `visit_id BIGINT UNSIGNED NULL`; `prescription_date DATE NOT NULL`; `diagnosis TEXT NULL`; `notes TEXT NULL`; `status ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active'`; `created_by BIGINT UNSIGNED NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `investigations` | `id BIGINT UNSIGNED AI PK`; `patient_id BIGINT UNSIGNED NOT NULL`; `visit_id BIGINT UNSIGNED NULL`; `test_name VARCHAR(255) NOT NULL`; `test_category VARCHAR(100) NULL`; `instructions TEXT NULL`; `status ENUM('ordered','sample_collected','in_progress','completed','cancelled') NOT NULL DEFAULT 'ordered'`; `ordered_by BIGINT UNSIGNED NULL`; `ordered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `completed_at TIMESTAMP NULL`; `notes TEXT NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `invoices` | `id BIGINT UNSIGNED AI PK`; `patient_id BIGINT UNSIGNED NOT NULL`; `invoice_number VARCHAR(50) NOT NULL UNIQUE`; `invoice_date DATE NOT NULL`; `subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00`; `discount DECIMAL(12,2) NOT NULL DEFAULT 0.00`; `tax DECIMAL(12,2) NOT NULL DEFAULT 0.00`; `total DECIMAL(12,2) NOT NULL DEFAULT 0.00`; `paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00`; `due_amount DECIMAL(12,2) GENERATED ALWAYS AS (total - paid_amount) STORED`; `status ENUM('draft','issued','paid','partial','cancelled','refunded') NOT NULL DEFAULT 'draft'`; `notes TEXT NULL`; `created_by BIGINT UNSIGNED NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `payments` | `id BIGINT UNSIGNED AI PK`; `patient_id BIGINT UNSIGNED NULL`; `payment_type ENUM('appointment','procedure','investigation','consultation','admission','other') NOT NULL`; `payment_method ENUM('cash','card','mobile_banking','bank_transfer','insurance','other') NOT NULL DEFAULT 'cash'`; `amount DECIMAL(12,2) NOT NULL`; `discount DECIMAL(12,2) NOT NULL DEFAULT 0.00`; `net_amount DECIMAL(12,2) GENERATED ALWAYS AS (amount - discount) STORED`; `reference_number VARCHAR(100) NULL`; `payment_date DATE NOT NULL`; `notes TEXT NULL`; `received_by BIGINT UNSIGNED NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |
| `beds` | `id BIGINT UNSIGNED AI PK`; `ward VARCHAR(100) NOT NULL`; `bed_number VARCHAR(50) NOT NULL`; `bed_type ENUM('general','semi_private','private','icu','ccu','hdu') NOT NULL DEFAULT 'general'`; `status ENUM('available','occupied','reserved','maintenance','cleaning') NOT NULL DEFAULT 'available'`; `current_patient_id BIGINT UNSIGNED NULL`; `notes TEXT NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |

Historical explicit indexes and FKs are recorded in the historical DDL ranges
cited above; this inventory does not imply new foreign keys for current
application-level relationships.

### Historical keys and relationship actions

| Table | Historical keys, indexes, constraints, and relationship actions |
|---|---|
| `users` | PK `id`; unique `email`; indexes on `email`, `role`, `is_active`. `email` therefore has a redundant non-unique index. No FK in this table. |
| `patients` | PK `id`; unique `register_number`; indexes on `register_number`, `full_name`, `phone`, `email`, `patient_type`, `status`, `created_by`. `register_number` has a redundant non-unique index. FK `created_by -> users.id ON DELETE SET NULL`. |
| `patient_login` | PK `id`; unique `patient_id` and `phone`; indexes on `phone` and `status`. `phone` has a redundant non-unique index. FKs `patient_id -> patients.id ON DELETE CASCADE`, `approved_by -> users.id ON DELETE SET NULL`. |
| `appointments` | PK `id`; indexes on patient, doctor, date, status, and `(appointment_date,status)`. FKs `patient_id -> patients.id`, `doctor_id -> users.id`, and `created_by -> users.id`, all `ON DELETE SET NULL`. |
| `visits` | PK `id`; indexes on patient, date, visit type, and creator. FKs `patient_id -> patients.id ON DELETE CASCADE`, `created_by -> users.id ON DELETE SET NULL`. |
| `clinical_notes` | PK `id`; indexes on patient, visit, note type, and creator. FKs `patient_id -> patients.id ON DELETE CASCADE`, `visit_id -> visits.id ON DELETE SET NULL`, `created_by -> users.id ON DELETE SET NULL`. |
| `admissions` | PK `id`; indexes on patient, status, and ward. FKs `patient_id -> patients.id ON DELETE CASCADE`, `admitting_doctor -> users.id ON DELETE SET NULL`, `created_by -> users.id ON DELETE SET NULL`. |
| `prescriptions` | PK `id`; indexes on patient, visit, prescription date, and creator. FKs `patient_id -> patients.id ON DELETE CASCADE`, `visit_id -> visits.id ON DELETE SET NULL`, `created_by -> users.id ON DELETE SET NULL`. |
| `investigations` | PK `id`; indexes on patient, visit, and status. FKs `patient_id -> patients.id ON DELETE CASCADE`, `visit_id -> visits.id ON DELETE SET NULL`, `ordered_by -> users.id ON DELETE SET NULL`. |
| `invoices` | PK `id`; unique `invoice_number`; indexes on patient, invoice number, and status. `invoice_number` has a redundant non-unique index. FKs `patient_id -> patients.id ON DELETE CASCADE`, `created_by -> users.id ON DELETE SET NULL`. |
| `payments` | PK `id`; indexes on patient, payment date, payment type, and receiver. FKs `patient_id -> patients.id ON DELETE SET NULL`, `received_by -> users.id ON DELETE SET NULL`. |
| `beds` | PK `id`; unique `(ward,bed_number)`; indexes on status and ward. FK `current_patient_id -> patients.id ON DELETE SET NULL`. |

These are historical constraints, not a recommendation to add FKs to the
newer adjunct tables whose declared child-ID widths do not match their parents.

## Cross-cutting identity, constraints, and authentication

1. **ID width and signedness:** all historical core PKs and declared core FKs shown above are `BIGINT UNSIGNED`. Newer migrations frequently declare references as `INT UNSIGNED` (prescriptions, notes, patient archive actor, investigation metadata, financial tables). No inspected source supports converting core IDs to signed values. PHP `(int)` casts are not SQL type evidence. Reconcile widths before adding foreign keys; do not silently narrow parent identifiers.
2. **Doctor identity:** `users.id` is an authenticated user/legacy clinical ID; `doctor_profiles.id` is a distinct canonical profile ID. `doctor_profiles.user_id` links a profile to a user, where one unambiguous active profile is required for reverse resolution. Keep legacy `doctor_id` columns where they refer to users, and use explicit `*_doctor_profile_id` columns for profile IDs. `appointments.doctor_id` and API response `doctor_id` do not always mean the same identity.
3. **Authentication tables are concurrently active:** doctors/staff/system-admin use `users` + `user_sessions`; content administrators use `admin_accounts` + `admin_sessions`; patients use `patient_login` + `patient_sessions`. Current middleware checks those legacy session tables. `auth_sessions` is an additional central registry with polymorphic `account_type/account_id`, not a replacement. Its account relationship cannot be a conventional FK to one account table. Retain all active tables for a fresh schema.
   - Historical DDL: `user_sessions` in `001_schema.sql:42-56`; `patient_login` and `patient_sessions` in `003_auth_conversion.sql:28-63`; `admin_accounts` in `003_auth_conversion.sql:69-79`; `admin_sessions` in `004_staff_registration_fixes.sql:14-27`.
   - Current central DDL and paths: `auth/003_central_sessions.sql:4-18`; `auth/middleware.php:61-147,689-802`; `auth/admin_login.php:80-81`; `auth/patients/login.php:19-31`.
4. **Foreign keys versus query relationships:** retain the historical explicit FKs only when the child and parent SQL types match. Current profile attribution, appointment history/notifications/financial links, admission-bed coordination, and central auth account identity are application-level links unless a migration explicitly defines an FK. Do not infer constraints from JOINs alone.
5. **Uniqueness:** historical and current evidence supports unique `users.email`, `patients.register_number`, `patient_login.phone`, `patient_login.patient_id`, `admin_accounts.username`, `invoices.invoice_number`, bed `(ward, bed_number)`, and current appointment request/idempotency and payment idempotency/reference indexes. It does not settle a database-level unique constraint on `patients.phone`. The historical DDL also creates redundant non-unique indexes alongside unique keys for users email, patient registration number, patient-login phone, session tokens, admin username, and invoice number; avoid preserving those duplicate indexes in a consolidated schema.
6. **Legacy schema artifacts:** `001_schema.sql` also contains the separate `vital_signs` table; it is active in current endpoints. It must not be mistaken for the missing inline `visits.vital_signs` column. Historical migration `002_seed.sql` is not a schema source and its records are not included or assessed here.

## Compatibility conclusion

The historical DDL is useful as a structural reference, but it is **not safe to import unchanged** as the fresh application's schema. Most core tables have a historical base definition; that does not verify the actual cPanel database. At minimum, the current status/type domains, missing scalar columns, invoice balance representation, staff-role coverage, current attribution fields, and narrow adjunct IDs must be reconciled before an initial schema is approved.

No MySQL/MariaDB syntax or empty-database import test was performed. No application code, database, or historical migration was modified.
