# Clinical Encounter Architecture

## Status and scope

The current planning baseline proposes `visits` as the sole canonical
clinical encounter table. Do not create an `encounters` table or a second
encounter master. This is a proposed implementation direction, not a change
already made to the application. Encounter-named routes and identifiers must
be classified individually; names alone do not prove their ID namespace.

This is a repository audit and relationship specification, not an approved
initial schema. No application code was changed, no SQL was executed, and no
database was accessed. Historical DDL comes from commit
`11a730859d043e7b2c21b247e367f0b83cd2a6e2`; it is not proof of the deployed
cPanel schema.

## Canonical relationship model

| Parent | Child / column | Meaning | Evidence and constraint status |
|---|---|---|---|
| `patients.id` | `visits.patient_id` | Patient owns the visit | Explicit FK in historical `001_schema.sql`; PHP also applies patient-scope checks. |
| `users.id` | `visits.created_by` | User who created the visit | Explicit historical FK; this is a user ID, not a doctor-profile ID. |
| `doctor_profiles.id` | `visits.responsible_doctor_profile_id` | Clinician responsible for the visit | Current attribution migration and API writes establish the application relationship; no FK is declared there. Keep separate from `created_by`. |
| `visits.id` | `clinical_notes.visit_id` | Visit associated with a note | Explicit historical FK (`ON DELETE SET NULL`); current note APIs permit null and also support admission-linked notes. |
| `visits.id` | `vital_signs.visit_id` | Visit associated with a structured observation | Explicit historical FK (`ON DELETE SET NULL`); nullable to support patient/admission observations not attached to a visit. |
| `visits.id` | `prescriptions.visit_id` | Visit associated with a prescription | Explicit historical FK (`ON DELETE SET NULL`); current prescription API accepts an optional `visitId`. |
| `visits.id` | `investigations.visit_id` | Visit associated with an investigation | Explicit historical FK (`ON DELETE SET NULL`); current create API accepts an optional `visit_id`. |
| `appointments.id` | Proposed `visits.appointment_id` | Optional appointment associated with a visit | Proposed only; no current column/write exists. Keep nullable and non-unique until cardinality is established. |
| `admissions.id` | No visit master link in current code | Admission/inpatient encounter association | Admission create does not create a visit. Clinical child records can instead have `admission_id` and nullable `visit_id`. Inpatient visit granularity remains a policy decision. |

Historical child FKs use `BIGINT UNSIGNED` visit IDs. Several current adjunct
migrations declare relationship columns as `INT UNSIGNED`; those columns must
not be carried into a new visit FK unchanged. In particular,
`patient_medical_history.encounter_id`, `patient_referrals.encounter_id`,
`procedure_orders.encounter_id`, and `investigations.encounter_id` are
unresolved identifiers, not established `visits.id` links.
Relationship actions above describe historical DDL only, not the current
production database.

## Identity and ownership rules

1. `patients.id` is the patient identity. `visits.patient_id` must identify that
   patient.
2. `users.id` is an application-account identity. `visits.created_by` and
   clinical actor fields refer to users.
3. `doctor_profiles.id` is a distinct clinician-profile identity.
   `responsible_doctor_profile_id` must not be copied into `created_by` or
   treated as a `users.id`. Legacy `doctor_id` fields may still refer to
   `users.id`; their meaning must be verified per column.
4. Every child write that supplies both `patient_id` and `visit_id` should
   verify that the visit exists and belongs to that patient, in addition to
   checking the acting user's patient scope. Current validation is inconsistent:
   prescription creation checks the supplied visit's patient; notes, structured
   vitals, and investigations do not consistently do so. Referral, procedure,
   and patient-history paths accept unresolved `encounter_id` fields; do not
   treat them as visit IDs until their namespaces are proven.
5. A visit delete currently performs a hard `DELETE`. Historical child FKs set
   `visit_id` to NULL, which preserves child rows but removes their visit
   association. Confirm this lifecycle before choosing fresh-schema delete
   actions or a soft-delete policy.

## Clinical workflow findings

| Workflow | Current behavior | Canonical treatment / gap |
|---|---|---|
| Patient registration and patient account | `patients/create.php` creates a patient. Patient portal registration is a separate `patient_login` workflow. | Keep patient master and patient authentication distinct; neither creates a visit. |
| Appointment booking and consultation | Appointment APIs create/update `appointments`. Completion/status changes do not create or link a `visits` row. | Proposed baseline permits an optional appointment-to-visit link. Do not add a unique link or claim current linkage; appointment cardinality remains unresolved. |
| Consultation | `VisitPage` creates a `visits` row; emergency prescribing also creates a visit before the prescription. | These are canonical visit creation paths. Keep `/clinical/encounters-create.php` only as an explicitly documented route alias if required. |
| History-taking sheet | `VisitForm` submits narrative fields, inline `vitalSigns`, and `clinicalContext`; the PHP visit endpoint stores `clinical_context` and JSON-encodes `vital_signs`. | Save history-taking content against `visits`; the frontend mapper currently does not map `clinical_context` back from API responses. |
| Structured vitals | `/vitals/create.php` writes numeric measurements to `vital_signs`; it accepts optional `visit_id`. | Use `vital_signs` as the structured, timestamped observation store. The current frontend vital service does not expose a `visitId` argument. |
| Clinical notes | Note APIs write `clinical_notes` with nullable `visit_id` and/or `admission_id`. | Preserve the separate note table; attach visit/admission only after ownership validation. |
| Prescriptions | Standard and emergency prescription workflows accept `visitId`; emergency workflow creates a visit first. | Preserve `prescriptions.visit_id`; association is optional for other workflows. |
| Investigations | API insert supports both `visit_id` and `encounter_id`; frontend service exposes/sends only `encounter_id`. No active caller supplying that service field was found. | Keep the two identifiers separate until `encounter_id` provenance is verified. Align new visit references to `visit_id`; do not reinterpret existing values. |
| Admission and ward work | Admission create updates `admissions` and optionally `beds`; it does not create a visit. `ward_rounds` has an admission link; the SOAP note UI writes `clinical_notes` but omits admission ID. | Proposed baseline: a distinct assessment may create a visit; daily progress belongs in `clinical_notes` and does not create a visit. Resolve `ward_rounds` compatibility and admission linkage before changing writes. |
| Follow-up/history | Patient timeline queries `visits` directly; patient-history records have an unchecked `encounter_id`. | Keep follow-up history under patient ownership; do not attach its unresolved ID to a visit without source evidence. |
| Doctor dashboard | Visit lists and patient timeline use `visits`; no separate encounter master is established. | Use the visit primary key consistently across dashboard links and clinical child records. |
| Patient dashboard | Uses visits, prescriptions, vitals, timeline and a legacy encounters query for discharge summary. | Remove the parallel encounter DTO/query and apply explicit patient-visible filtering to clinical data. |

## Vital-sign coexistence strategy

Two representations exist and are not synchronized:

- `visits.vital_signs`: JSON submitted with a visit form and returned as a
  snapshot by visit APIs. The historical base DDL does not define this column;
  the application proves JSON-text usage but not its exact SQL type.
- `vital_signs`: separate structured rows with numeric measurement columns,
  timestamp, recorder, and optional visit/admission links. Historical DDL
  defines this normalized table and current vitals APIs use it.

**Recommended target behavior (requires clinical/product acceptance before
implementation):**

1. Make structured `vital_signs` rows the source of truth for new measurements,
   trends, latest-value displays, and measurement provenance.
2. Treat existing inline JSON as a historical visit snapshot. Display it as a
   visit-time snapshot with its provenance; do not silently backfill, delete, or
   merge it into structured rows.
3. Do not dual-write one new measurement to both stores. Update the visit form
   and PHP API together so new readings are written once to `vital_signs` with
   the applicable `visit_id` (or `admission_id`), and the visit response can
   present a derived view without storing a second independently editable copy.
4. Do not deduplicate historical values based only on equal values or dates;
   the source data has no shared observation identity.
5. Keep the existing inline field/API response available during a coordinated
   transition, but make its read-only legacy status explicit before changing
   clients.

The current `clinical/observations-create.php` endpoint also writes a minimal
row to `vital_signs` instead of persisting the submitted observation value
fields, and its frontend service sends `patient_id` while that endpoint
requires `patientId`. This needs coordinated API/service correction before
that route can serve as a reliable structured observation writer.

## API naming and response contract

- Database identity is `visits.id`; child APIs should use `visit_id` and
  frontend models should expose `visitId`.
- The existing `/clinical/encounters-create.php` and
  `/clinical/encounters-list.php` routes operate on `visits`. Their route names
  can temporarily remain aliases, but their payloads, response DTOs, and
  permissions must describe the canonical visit entity.
- `clinicalNotesService.getEncountersByPatient()` sends `patient_id`; the PHP
  list route reads `patientId`. The request builder preserves parameter keys,
  so the filter is not received as intended.
- That list route returns `{items, pagination}` while the service and hook
  declare `Encounter[]`. The discharge component then calls `.find()` on that
  value. This is an active response-shape mismatch.
- The legacy `Encounter` DTO expects fields such as `status`,
  `encounterType`, and `startDate` that are not established by the current
  visits schema/API. The discharge component searches for `status ===
  "InProgress"` even though visits do not have a verified status field.
- Investigation API/frontend contracts still expose `encounter_id` /
  `encounterId`; history, referrals and procedures also persist
  `encounter_id`. The namespace is unresolved for these fields. Do not map
  them to `visit_id` or remove them until each producer and any stored values
  are classified. If a field is proven to carry a visit ID, use an explicit
  temporary compatibility alias and validate patient ownership.
- Visit list/get responses add aliases such as `responsible_doctor_id` and
  `created_by_user_id`, but create/update return different field sets.
  Standardize responses around separate `responsible_doctor_profile_id` and
  `created_by`/`created_by_user_id` fields; do not conflate the identities.

## Validation and release gates

Before implementation or schema approval:

- resolve the endpoint and frontend contract mismatches above;
- identify the value source/namespace for each legacy `encounter_id`, including
  external clients, before planning a migration;
- validate patient ownership for every non-null child `visit_id`;
- reconcile all child ID widths and signedness to the selected parent IDs;
- approve optional appointment linkage/cardinality and inpatient visit
  granularity;
- approve the vital-sign source-of-truth transition and visit-delete behavior;
- verify patient-facing timeline/clinical-note visibility against
  `state`, `patient_visible`, and the actual patient session permissions.

