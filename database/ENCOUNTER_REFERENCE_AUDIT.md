# Encounter / Visit Reference Audit

## Scope and counting method

This audit covers the primary PHP API source and SQL migrations in
`public_html/api`, plus React TypeScript source in
`source_build/dr.armankabir-main/src/frontend/src`. It excludes generated
bundles from the source totals, but checked the root application entry point
and its relevant loaded bundles. The root app entry is
`public_html/index.html:13`; the loaded chunks confirm the same legacy request
shapes. A second `public_html/public_html/` copy exists and is not included in
primary-source totals; its deployment status is unverified.

Counts are literal token hits unless stated otherwise:

- **1,014** hits for the requested ten terms
  (`encounters`, `encounter_id`, `encounterId`, `visit_id`, `visitId`, `visits`,
  `clinical_notes`, `vital_signs`, `prescriptions`, `investigations`) across the
  primary PHP/SQL and React source.
- **68** hits for `encounters`, `encounter_id`, and `encounterId`, on **57
  source lines** across 20 files.
- **171** hits for `visit_id` and `visitId` (97 PHP/SQL, 74 React), on **121
  source lines**.
- **Two active PHP endpoints** contain physical SQL references to a table
  named `encounters` (four lines: metadata check and `SELECT` in each endpoint).
  No `CREATE TABLE encounters` definition was found.

The generated root assets also retain the investigation `encounter_id` payload
and the encounters-list query. Those are deployed build artifacts, not
independent source definitions; update/rebuild them only as part of a later
coordinated code implementation.

The secondary `public_html/public_html/api/` copy has legacy route text in
`clinical/encounters-list.php:4,37-38` and
`clinical/encounters-create.php:4`. Its deployment status is unverified; the
root API is the primary source used for the counts and must not be silently
assumed equivalent to this nested copy.

The classification/action column below reflects the earlier route/reference
inventory. For the current Command 6 plan, use
[ENCOUNTER_FIELD_MIGRATION_MAP.md](./ENCOUNTER_FIELD_MIGRATION_MAP.md) as the
authoritative disposition: a persisted `encounter_id` must not be treated as a
visit ID until its producer and namespace are verified.

## Every legacy encounter identifier occurrence

The following inventory records every matched source line for the three
legacy-name tokens. The **classification/action** applies to each listed line
or range.

| File and line(s) | Current operation/meaning | Classification and canonical treatment |
|---|---|---|
| `public_html/api/investigations/migration.sql:144` | Adds `investigations.encounter_id INT UNSIGNED`. | Migration definition; namespace unresolved. Do not include or remove from a final schema until external callers and any retained data are classified. |
| `public_html/api/investigations/create.php:94,99,110` | Inserts both `visit_id` and request-supplied `encounter_id`. | Active write; keep the two values separate. `visit_id` is the verified visit relationship; `encounter_id` is unresolved. |
| `public_html/api/investigations/migrate.php:133` | Runtime migration adds `encounter_id INT UNSIGNED`. | Legacy migration path; do not run as an initial-schema substitute. Final disposition depends on ID provenance and approved API compatibility. |
| `public_html/api/patients/overview.php:126` | Reads `patient_medical_history.encounter_id`. | Active read; preserve as unresolved until the field's source is identified. |
| `public_html/api/patients/history-migration.sql:14` | Defines `patient_medical_history.encounter_id INT UNSIGNED`. | Migration DDL; no visit relationship is verified. Do not rename or constrain as a visit ID without evidence. |
| `public_html/api/patients/overview-migration.sql:48` | Defines `patient_referrals.encounter_id INT UNSIGNED`. | Migration DDL; namespace unresolved; no visit FK is established. |
| `public_html/api/patients/history.php:127,132,134,140` | Accepts and inserts `encounter_id` into patient history; no visit existence/ownership validation. | Active write; do not reinterpret as `visit_id`. If later proven to be a visit, add explicit validated compatibility handling. |
| `public_html/api/patients/referrals.php:123-131` | Accepts an encounter ID; checks a physical `encounters` table and validates patient only if that table exists. | Active conditional query; queried namespace is literally `encounters`, but no DDL/source proves it equals visits. Do not redirect without provenance. |
| `public_html/api/patients/referrals.php:162,170,188` | Inserts the value into `patient_referrals.encounter_id`. | Active write; persisted namespace unresolved; no visit FK or conversion is approved. |
| `public_html/api/procedures/migration.sql:36` | Defines `procedure_orders.encounter_id INT UNSIGNED`. | Migration DDL; namespace unresolved; do not replace with `visit_id` until proven. |
| `public_html/api/procedures/payment.php:345-354` | Conditionally checks and queries a physical `encounters` table. | Active query; no repository definition proves `encounters.id` equals `visits.id`. Do not redirect it to visits yet. |
| `public_html/api/procedures/payment.php:375,381,394` | Inserts `encounter_id` into `procedure_orders`. | Active write; preserve the field during analysis; no ID conversion or FK is approved. |
| `public_html/api/auth/policy.php:101` | Registers the legacy encounters-list route. | Route/policy, not a table relationship; retain only as a documented route alias if needed. |
| `public_html/api/auth/policy.php:241,245` | Applies view/create permissions to the legacy list/create route names. | Authorization mapping; keep aligned with canonical visit routes and permissions. |
| `public_html/api/clinical/encounters-list.php:4,37-38` | Legacy route/documentation and error messages. The SQL at lines 27 and 30 reads `visits`. | Active compatibility route using canonical table; keep only if needed and document as visits. The actual `patientId` request parameter must be aligned with the client. |
| `public_html/api/clinical/encounters-create.php:4,31,33,35` | Legacy route name/variable/audit label; SQL at line 19 inserts into `visits`. | Active compatibility route creating a visit; rename internal terminology and audit entity, or retain an explicit alias. |
| `source_build/dr.armankabir-main/src/frontend/src/components/DischargeSummaryTab.tsx:38,121,137` | Requires an `Encounter[]`, then selects by `status === "InProgress"`. | Active consumer; replace with visit contract. Current API returns a paginated object and visit status is not established. |
| `source_build/dr.armankabir-main/src/frontend/src/components/PatientDashboard.tsx:2480,4687` | Fetches encounters and passes them to discharge summary. | Active query/prop; use canonical visits and the corrected response shape. |
| `source_build/dr.armankabir-main/src/frontend/src/types/index.ts:375,390,415,433` | Defines an `Encounter` model and `encounterId` fields on observation/order/note DTOs. | Type-model references; classify each consumer. The `Encounter` route is backed by `visits`, but other DTO identifiers are not proof that every stored `encounter_id` is a visit. |
| `source_build/dr.armankabir-main/src/frontend/src/services/clinicalNotes.ts:4,14,16,21` | Service comments/routes, list query, and create payload. List sends `patient_id`; create sends `patient_id`. | List is active but parameter mismatches PHP `patientId`; create service has no call site found and payload mismatches required `patientId`. Replace with visit service or align contracts. |
| `source_build/dr.armankabir-main/src/frontend/src/services/visits.ts:4` | Documentation says visits/encounters. | Comment only; describe visits as the canonical encounter. |
| `source_build/dr.armankabir-main/src/frontend/src/services/investigations.ts:31,117` | DTO exposes `encounterId`; create request sends `encounter_id`. | Service contract; no active caller passing this property was found. Namespace unresolved; do not rename to `visitId` until provenance is confirmed. |
| `source_build/dr.armankabir-main/src/frontend/src/hooks/useQueries.ts:191,196` | Queries/mutation use an `encounters` cache key and legacy service. | Active query hook; replace/alias to visit query; `useCreateEncounter` has no call site found. |

### Physical `encounters` SQL references

1. `public_html/api/patients/referrals.php:127,130` — table-existence check
   and `SELECT patient_id FROM encounters`.
2. `public_html/api/procedures/payment.php:349,353` — table-existence check
   and `SELECT patient_id FROM encounters`.

Both checks are conditional. If the table is absent, the endpoints skip
encounter ownership validation and still attempt to store the supplied
`encounter_id`. There is no DDL in the repository or recovered historical
schema for a physical `encounters` table. This proves an unresolved/fragile
contract, not that the value is a visit ID. The checked-in React callers omit
the field; no live values or external callers were inspected. Do not replace
these lookups with `visits` until the value namespace is established.

## Canonical visit and child-table usage index

This index groups source files by operation so repeated references to a table
can be reviewed without treating every word in comments as a separate entity.
The exact encounter-name occurrences are enumerated above.

| Table | Read/list/report paths | Create/update/delete paths | Frontend workflows |
|---|---|---|---|
| `visits` | `public_html/api/visits/list.php`, `get.php`; `clinical/encounters-list.php`; `patients/timeline.php`; visit/prescription context endpoints. | `visits/create.php`, `update.php`, `delete.php`; `clinical/encounters-create.php`. | `services/visits.ts`; `VisitPage.tsx`; `EmergencyPrescription.tsx`; `PatientProfile.tsx`; `PatientDashboard.tsx`; visit form. |
| `clinical_notes` | `clinical/notes-list.php`; patient timeline; dashboard note queries. | `clinical/notes-create.php`, `progress-create.php`, `progress-update.php`, `progress-amend.php`, `progress-finalize.php`, `notes-delete.php`. | `services/clinicalNotes.ts`, `hooks/useQueries.ts`, patient/discharge views. |
| `vital_signs` | `vitals/list.php`, `latest.php`; `clinical/observations-list.php`; patient timeline/overview/dashboard. | `vitals/create.php`, `vitals/action.php`; `clinical/observations-create.php`. | `services/vitals.ts`; patient profile/dashboard and ward-round workflows. |
| `prescriptions` | `prescriptions/list.php`, `get.php`; patient timeline and prescription-context reads. | `prescriptions/create.php`, `update.php`, `action.php`, `delete.php`; medication administration endpoints. | `services/prescriptions.ts`; `VisitPage.tsx`; `EmergencyPrescription.tsx`; patient/discharge and prescription forms. |
| `investigations` | `investigations/list.php`, `get.php`; result/timeline/dashboard queries. | `investigations/create.php`, `update-status.php`, `update-result.php`, action/delete and migration paths. | `services/investigations.ts`; patient profile and investigation tracker/payment UI. |

## Workflow findings

| Workflow | Evidence | Finding and treatment |
|---|---|---|
| Patient registration → patient record | `patients/create.php`; patient portal has separate `auth/patients/register.php`. | Patient creation is not itself a visit. Keep account identity separate. |
| Appointment → consultation | `appointments/create.php`, `appointments/update.php`, `appointment_central_service.php`. | Appointment writes/status transitions do not write `visit_id` or create a visit. Decide appointment-to-visit policy; do not infer a foreign key. |
| Consultation → visit | `VisitPage.tsx:44,173-176`; `visits/create.php`; emergency path below. | Manual visit form creates canonical `visits` record. |
| History sheet → visit | `VisitForm.tsx:1497-1595`; `services/visits.ts`; `visits/create.php`. | Narrative/history context is saved on the visit. `clinical_context` is not mapped back by the visit frontend mapper. |
| Vitals → inline and structured forms | `VisitForm.tsx:1497-1590`; `visits/create.php`; `vitals/create.php`; `vitals.ts`; `clinical/observations-create.php`. | Two representations are not synchronized; structured API service omits visit ID; observation route also has a casing mismatch and does not store observation values. |
| Clinical notes → visit/admission | `clinical/notes-create.php`, `progress-create.php`. | Both IDs are optional; admission-linked notes can have no visit. Supplied visit ownership is not consistently checked. |
| Prescription → visit/patient | `prescriptions/create.php:34-35,109-140`; `services/prescriptions.ts`; emergency flow. | Standard and emergency workflows use `visitId`; endpoint validates visit belongs to patient on create. |
| Investigation → visit/patient | `investigations/create.php:94-110`; `services/investigations.ts:31,117`. | API can store both identifiers. The service can serialize `encounterId`, but no active caller passing it was found. Patient scope is checked; visit-to-patient ownership is not checked. Keep the two ID fields separate. |
| Admission → inpatient records | `admissions/create.php`; ward-round, note, vital and prescription APIs. | Admission creation updates admission/bed state, not visits. Child records can be admission-linked. Decide inpatient visit granularity. |
| Follow-up → prior history | `patients/timeline.php`; `patients/history.php`; history feature UI. | Timeline uses visit IDs; patient medical history stores unchecked `encounter_id`. |
| Doctor timeline/dashboard | `patients/timeline.php`; `visits/list.php`; `PatientProfile.tsx`. | Visit reads use `visits`; identity must remain consistent with child references. |
| Patient-visible records | `clinical/notes-list.php`; `patients/timeline.php`. | Notes-list filters patient views by `state`, `patient_visible`, and deletion. Timeline checks `status` for drafts and does not explicitly check `patient_visible`; verify authorization and align filtering before relying on timeline as patient-visible source. |

## Potential source files for coordinated follow-up after approval

No application files were changed in this audit. The following are the
identified code/migration touchpoints for an approved implementation:

- Persisted `encounter_id` paths: `public_html/api/patients/history.php`,
  `patients/overview.php`, `patients/referrals.php`,
  `patients/history-migration.sql`, `patients/overview-migration.sql`,
  `procedures/payment.php`, `procedures/migration.sql`,
  `investigations/create.php`, `investigations/migration.sql`, and
  `investigations/migrate.php`.
- Legacy route, payload, response, and permission paths:
  `public_html/api/clinical/encounters-create.php`,
  `clinical/encounters-list.php`, `auth/policy.php`,
  `source_build/dr.armankabir-main/src/frontend/src/services/clinicalNotes.ts`,
  `hooks/useQueries.ts`, `types/index.ts`,
  `components/DischargeSummaryTab.tsx`, `pages/PatientProfile.tsx`, and
  `components/PatientDashboard.tsx`.
- Visit DTO and history/vital mapping:
  `source_build/dr.armankabir-main/src/frontend/src/services/visits.ts`,
  `components/VisitForm.tsx`, `services/vitals.ts`,
  `services/clinicalNotes.ts`, `public_html/api/clinical/observations-create.php`,
  `public_html/api/vitals/create.php`, and `public_html/api/visits/create.php`,
  `update.php`, `get.php`, and `list.php`.
- Appointment/admission integration, only if policy approves a relationship:
  appointment create/update/service and `public_html/api/admissions/create.php`.
- Patient-visible timeline consistency:
  `public_html/api/patients/timeline.php` and `clinical/notes-list.php`.

## Validation record

- Searched source and migration references; no `CREATE TABLE encounters` was
  found.
- Confirmed both physical `encounters` SQL call sites and all listed
  `encounter_id` persistence sites.
- Confirmed root `index.html` loads bundles containing the legacy
  encounters-list request and investigation `encounter_id` payload.
- No PHP tests, React tests, build, SQL import, or database connection was run.
  This report does not claim runtime validation.

