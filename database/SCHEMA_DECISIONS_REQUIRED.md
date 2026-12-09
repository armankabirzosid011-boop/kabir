# Schema Decisions Required

This file lists only matters that repository evidence does not settle. It is
not approval to create or import a schema. No cPanel connection or database
test was performed.

## 1. Provide a structure-only export of the deployed database

The repository's historical DDL is from commit
`11a730859d043e7b2c21b247e367f0b83cd2a6e2`; it cannot establish which
migrations or manual changes exist in the actual cPanel database.

**Needed:** a reviewed schema-only export from the old database (for example,
`mysqldump --no-data --skip-triggers ...`) containing table definitions and
indexes only. Exclude all `INSERT` data and credentials. Do not provide `.env`
or a live connection string.

**Decision/effect:** use this export only to compare structure. It is not a
source for patient/application records and must not be imported into the new
database. The export is not strictly needed to draft a fresh schema from
repository evidence, but it is required before claiming that the schema
matches the deployed database or planning a structure-preserving migration.

## 2. Should `patients.phone` be globally unique in the database?

Current patient creation queries for an existing phone and rejects a duplicate,
but the historical schema has only a non-unique index. The current patient
update path does not show the same duplicate check. The separate `patient_login`
table does enforce unique phone numbers for portal accounts.

**Choose one:**

- Enforce uniqueness for non-NULL patient phone numbers with a database unique
  key, matching the apparent create-time policy; or
- Allow a phone number to be shared/reused across patient records and retain
  application-level checks only where intended.

Until decided, do not add `UNIQUE(patients.phone)` to the proposed schema.
Evidence: `patients/create.php:69-75`, `patients/update.php:148`, historical
`001_schema.sql:82,100`, and historical `003_auth_conversion.sql:30-32`.

## 3. Canonical clinical encounter and legacy ID namespaces

The current planning baseline proposes `visits` as the sole canonical
clinical encounter table. Do not create an `encounters` table or a second
encounter master. This does **not** prove that every persisted
`encounter_id` contains a `visits.id`.

The referral and procedure endpoints conditionally look up a physical
`encounters` table, but no such DDL or verified caller/value source was found.
Investigations, patient history, referrals, and procedures have separate
`encounter_id` columns. Their types and stored values do not establish the
namespace. Do not rename, backfill, add a visit FK, or redirect those lookups
to `visits` until the producer and any stored values are confirmed.

Legacy route names that are verified to read/write `visits` may remain
compatibility aliases. The detailed field-level map and evidence are in
`ENCOUNTER_FIELD_MIGRATION_MAP.md` and `ENCOUNTER_REFERENCE_AUDIT.md`.
Implementation remains pending plan review and approval.

## 4. Fresh-install schema draft decisions

These are unresolved deployment and compatibility choices discovered while
drafting `initial_schema.sql`. The schema is a review draft, not an instruction
to import it.

### 4.1 Public appointment requests without a patient

Some public booking paths can create an appointment request before a permanent
patient record exists. The new workflow requires registration before booking,
and the draft makes `appointments.patient_id` mandatory.

**Choose:** update public booking to require/select a registered patient, or
introduce a separate booking-request record that is linked to a patient only
after registration. Do not weaken the patient FK or store patientless
appointments as a workaround.

### 4.2 Treating doctor required on every Visit

The draft leaves `visits.responsible_doctor_profile_id` nullable because the
current create endpoint accepts it as optional. The desired architecture says
each Visit records the actual treating doctor.

**Choose:** update all Visit creation callers and require a doctor profile at
creation, or explicitly approve a temporary nullable compatibility period.
`visits.created_by` remains a `users.id` authorship field and is not a
substitute for the treating doctor profile.

### 4.3 Initial RBAC and first administrator

The schema creates RBAC and separate authentication tables but inserts no
roles, permissions, or account rows.

**Choose:** provide separately reviewed non-personal role/permission seed data
and specify a secure first-admin bootstrap, or confirm that application setup
creates these records. Never use a default or hardcoded password.

### 4.4 Cross-doctor sharing

The draft includes request, grant, and access-audit tables to meet the
multi-doctor sharing requirement. Current APIs do not enforce these tables.

**Approve the policy before implementation:** which data scopes can be granted,
whether a grant may target a single Visit, required purpose, expiry defaults,
revocation behavior, and whether a doctor must request access for each
patient. No grant row should be treated as authorization until the matching
API checks and audit events exist.

### 4.5 Abnormal investigation result calculation

Current investigation-list and dashboard-alert readers query
`investigation_results.is_abnormal`, but the active result writer does not
calculate or persist it. The draft includes the column with a default of zero
only to preserve the read contract; this does not implement abnormality
detection.

**Choose:** define and implement a clinical/reference-range calculation rule,
or disable/replace abnormal-result alerts until validated. Do not assume that
string comparison of result and reference range is clinically safe.

### 4.6 Soft-delete enforcement

The draft has Visit deletion metadata, but the current application has hard
delete paths and no complete restore/approval policy.

**Approve before implementation:** who can request or approve deletion,
required reason, audit content, how normal lists exclude deleted Visits, who
can inspect/restore them, and whether two-person approval is required. Never
allow linked notes, prescriptions, investigations, or vital signs to cascade
delete.

### 4.7 Fresh-schema type reconciliation and legacy fields

The draft widens verified application identity references to match
`BIGINT UNSIGNED` parent IDs (including the investigation catalogue reference
and procedure user/note references). It retains four `encounter_id` columns as
`INT UNSIGNED` without a Visit FK because their namespace is unverified.

**Confirm:** accept the fresh-install type widenings and retain legacy
`encounter_id` fields unchanged until their producers and any legacy values
are confirmed. Do not convert any of these fields to `visit_id` based on name
alone.

### 4.8 Remaining patient identity and appointment cardinality decisions

The existing question about global uniqueness of `patients.phone` remains
open; the draft does not enforce it. The draft also deliberately does not
make `visits.appointment_id` unique because repository evidence does not
establish one Visit per appointment.

**Confirm:** whether patient phone numbers may be shared/reused and preserve
the non-unique appointment-to-Visit relationship unless a verified workflow
proves one-to-one cardinality.

See `INITIAL_SCHEMA_VALIDATION_REPORT.md` for draft blockers and validation
status. No database was connected to or modified.

### 4.9 Appointment-to-Visit linkage and duplicate prevention

The draft permits `visits.appointment_id`, but the current `visits/create.php`
writer does not accept or persist it. The current schema therefore cannot by
itself complete the appointment → check-in → Visit linkage.

**Choose/implement:** update the coordinated API and React callers to submit
the appointment ID and validate that the appointment, patient, assigned
doctor, and actual treating doctor agree. Decide whether repeated requests
reuse a Visit, reject duplicates, or may intentionally create multiple Visits.
Do not add a unique constraint until the supported cardinality is confirmed.

### 4.10 New vital-sign write path

The approved planning baseline says structured `vital_signs` is the source of
truth for new measurements, while legacy `visits.vital_signs` JSON remains
readable. Current Visit creation still writes submitted measurements to the
JSON column.

**Choose/implement:** update API and React forms so new observations use the
structured table, keep JSON read compatibility for historical records, and
avoid dual-writing independent representations. Do not silently migrate or
delete historical JSON.

### 4.11 Admission doctor-profile identity migration conflict

`004_central_clinical_doctor_identity.sql` attempts to create an index on
`admissions.doctor_profile_id` without adding that column. The historical
admissions DDL does not include it, while current admissions code and migration
005 use `responsible_doctor_profile_id`. The schema draft includes only the
verified `responsible_doctor_profile_id` relationship and does not add a
second potentially conflicting doctor-profile field.

**Choose:** correct/retire the 004 admissions index operation, or provide
source evidence that `admissions.doctor_profile_id` has a distinct business
meaning and should be retained separately.
