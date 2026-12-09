# Encounter / Visit Field Migration Map

## Status and classification rules

Planning only; no field, route, or endpoint was changed. A field named
`encounter_id` is not presumed to identify `visits.id`.

- **Verified Visit reference:** source DDL or SQL behavior identifies the value
  as a `visits.id`.
- **Another entity:** source code identifies a different entity.
- **Legacy/unknown:** active legacy name or route, but no reliable parent
  definition or producer is available.
- **Unresolved:** more than one namespace is plausible; do not migrate or add
  a foreign key until provenance is established.

The repository-wide reference audit records **68 literal hits** for
`encounters`, `encounter_id`, and `encounterId` on 57 source lines across 20
primary-source files, and **171 hits** for `visit_id` and `visitId` on 121
source lines. Many are local state, comments, DTOs, or route names rather than
database columns. See
[ENCOUNTER_REFERENCE_AUDIT.md](./ENCOUNTER_REFERENCE_AUDIT.md) for the
complete `encounter*` line inventory and canonical-table source index. This
map groups routine `visit_id`/`visitId` API contracts and does not treat every
local UI variable or historical DTO property as a database relationship.

## Persisted fields and API contracts

| File / field | Actual current behavior and source | Classification | Proposed action and risk |
|---|---|---|---|
| `public_html/api/patients/referrals.php:123-131` — request `encounter_id` | Accepts an optional integer. If a physical table named `encounters` exists, queries that table's `patient_id` and checks patient ownership. If the table is absent, it skips the check. | **Unresolved** | Do not map to `visits.id`, rename, or create an FK yet. The code expresses an intent to reference `encounters`, but there is no repository DDL or verified producer. Risk: wrong-namespace IDs can pass or fail ownership checks incorrectly. |
| `public_html/api/patients/referrals.php:162-188` — `patient_referrals.encounter_id` | Inserts the supplied value. No later encounter join/lookup is evidenced in this endpoint; the response/list path can return the stored row. Migration column is `INT UNSIGNED`. | **Legacy/unknown** | Preserve the current optional API field until all consumers are inventoried. Do not backfill or constrain it as a visit. If proven to be a visit reference, introduce `visit_id` with compatibility handling and type reconciliation. |
| `source_build/dr.armankabir-main/src/frontend/src/components/ReferralLetter.tsx:280` | Current checked-in referral form submits referral details without `encounter_id`. No other current source caller supplying this field was found. | **No current source producer found** | An external client or older build may still send it. Do not infer that the field is unused in every deployment. |
| `public_html/api/procedures/payment.php:345-354` — request `encounter_id` | For a nonzero value, conditionally queries `encounters.patient_id` only if that table exists; the check is skipped otherwise. | **Unresolved** | Same restrictions as referrals. Do not substitute `visits.id`. Risk is high because current validation depends on optional table existence. |
| `public_html/api/procedures/payment.php:375-394` — `procedure_orders.encounter_id` | Inserts an optional `INT UNSIGNED` value. The create path does not join that column to a visit. The current procedure form does not send it. | **Legacy/unknown** | Keep the endpoint contract during review; do not add a visits FK or perform a data conversion. Decide after external-consumer and value-provenance review. |
| `source_build/dr.armankabir-main/src/frontend/src/pages/ProcedurePayment.tsx:103-124` | Current page posts procedure order fields without `encounter_id`; `services/procedures.ts` is a generic service and no checked-in call was found that supplies the field. | **No current source producer found** | Current UI regression risk appears low, but external clients and retained API behavior remain unknown. |
| `public_html/api/investigations/migration.sql:144`, `investigations/migrate.php:133` — `investigations.encounter_id` | Current migrations add an optional `INT UNSIGNED` column. | **Unresolved** | Do not use as a second visit key or remove it until callers/records are classified. Historical DDL separately defines `investigations.visit_id BIGINT UNSIGNED`. |
| `public_html/api/investigations/create.php:94-110` — `encounter_id` and `visit_id` | The endpoint inserts both optional values independently. It checks patient existence/scope but does not validate that `visit_id` belongs to that patient or validate `encounter_id` against any parent. | `visit_id`: **Verified Visit reference** by historical DDL; `encounter_id`: **Unresolved** | Add patient/visit consistency validation in a later approved implementation. Do not coalesce the two IDs. |
| `source_build/dr.armankabir-main/src/frontend/src/services/investigations.ts:31,117` — `encounterId` → `encounter_id` | Service DTO exposes `encounterId` and serializes it to the API field. No active caller passing `encounterId` was found in the checked-in React source. | **Unresolved** | Rename only after the actual source namespace is confirmed. Do not translate the property to `visit_id` merely because the form is clinical. |
| `source_build/dr.armankabir-main/src/frontend/src/types/index.ts:375,390,415,433` — `Encounter`, `Observation`, `ClinicalOrder`, and `ClinicalNote` DTOs | `Encounter.encounterId` is a string; the observation/order/note DTOs have optional numeric `encounterId`. These are client-side models; no common mapper to one persisted table was established. | **Legacy/unknown** | Trace each consuming service before changing any DTO. The legacy `Encounter` list route reads `visits`, but that does not prove that the other DTO IDs or stored `encounter_id` columns share its namespace. |
| `public_html/api/patients/history.php:127-140` — `patient_medical_history.encounter_id` | Accepts and inserts an optional integer; no visit existence or ownership lookup. `patients/overview.php:126` reads this field. History migration defines it as `INT UNSIGNED`. No source React caller explicitly supplying it was identified. | **Legacy/unknown** | Keep separate from visit identity pending provenance. If confirmed as a visit, add a new explicit visit relationship and validate ownership; do not reinterpret existing values. |
| `public_html/api/clinical/encounters-create.php:19,31-35` — route and `$encounterId` | SQL inserts into `visits`; `lastInsertId()` is fetched from `visits`, but the route variable and audit entity use “encounter.” | **Verified Visit reference** | Keep the endpoint as a compatibility alias if needed, but describe its result as `visit_id` in any future contract. This is the one legacy encounter-named path whose ID is verified as a visit. |
| `public_html/api/clinical/encounters-list.php:27,30` and `auth/policy.php:101,241,245` | Legacy route and permission names; list SQL reads `visits`. | **Route alias, not a separate entity** | Retain only as an explicit backward-compatible route alias if consumers require it. Do not create an `encounters` table. |

## Verified visit-ID paths

| Field / source | Current producer, consumer, and validation | Type / relationship status | Migration guidance |
|---|---|---|---|
| `visits.id` | Created by `visits/create.php`; returned to VisitPage, PatientProfile, and EmergencyPrescription. | Historical PK `BIGINT UNSIGNED`. | Canonical visit identity. Preserve IDs and distinguish from user/profile IDs. |
| `visits.created_by` | `visits/create.php` writes the authenticated `users.id`; response joins `users`. | Historical `BIGINT UNSIGNED`; user identity, not doctor profile. | Preserve as `users.id`. |
| `visits.responsible_doctor_profile_id` | Visit create accepts profile ID and validates it through `requireDoctorAction`; current UI/form can pass it. | Historical/current profile IDs are `BIGINT UNSIGNED`; not the same namespace as `users.id`. | Preserve profile identity and do not interchange it with `created_by`. |
| `clinical_notes.visit_id` | `notes-create.php` and `progress-create.php` accept nullable snake-case `visit_id`; `notes-update.php` updates note content but does not change the visit link. `DailyProgressNote.tsx:240` currently sends `visit_id: null`. | Historical `BIGINT UNSIGNED`; historical visit relationship. | Validate that visit and patient IDs agree. In inpatient progress flow, pass an explicit visit only when appropriate; do not create one per round. |
| `vital_signs.visit_id` | `vitals/create.php:70-95` accepts `visit_id` or `visitId`; current `services/vitals.ts` does not send either. `clinical/observations-create.php` accepts `visitId` but inserts no measurement values. | Historical `BIGINT UNSIGNED`; visit link is optional. | Update one writer/service contract; validate patient/visit consistency and keep unlinked measurements supported where appropriate. |
| `prescriptions.visit_id` | `prescriptions/create.php:33-35,109-139` and `update.php:32-34,68-80` look up `visits` and validate patient ownership. `services/prescriptions.ts` serializes `visitId` as `visit_id`; prescription forms pass visit IDs. | Historical prescription visit field `BIGINT UNSIGNED`, explicit relationship in historical DDL. Separate `medication_administrations.visit_id` is declared `INT UNSIGNED` by current migration. | Preserve validated prescription link; reconcile the medication-administration type mismatch before adding a FK. |
| `investigations.visit_id` | `investigations/create.php:94-110` stores `visit_id`; `clinical/orders-create.php:18-21` accepts camel-case `visitId`. Frontend investigation service currently serializes `encounterId`, not `visitId`. | Historical `BIGINT UNSIGNED`; explicit historical relationship. Current API does not validate the supplied visit's patient. | Align frontend to explicit `visitId` only after verifying call sites; validate the parent and patient. Keep the unresolved `encounter_id` separate. |
| `vital_signs.visit_id` in observation workflow | `clinical/observations-create.php:21-22` accepts `visitId` and stores it. The API's request also has a casing mismatch (`patientId` required while the service was previously found to send `patient_id`). | Historical visit key `BIGINT UNSIGNED`; current endpoint behavior needs contract correction. | Fix as a separately tested API compatibility phase; do not assume the observation value is persisted by this endpoint. |
| `medication_administrations.visit_id` | `prescriptions/administration-create.php:51-64` accepts `visitId`; migration DDL declares `visit_id INT UNSIGNED`. | Application-level visit intent; incompatible width with historical visit PK and no verified FK. | Validate and reconcile before adding a constraint. Do not silently cast/migrate historical values. |
| Frontend local `visitId` state and DTOs | `VisitPage.tsx`, `EmergencyPrescription.tsx`, `PrescriptionForm.tsx`, `NewPrescriptionMode.tsx`, `UpgradedPrescriptionEMR.tsx`, `PatientDashboard.tsx`, and `PatientProfile.tsx` carry visit identity into prescription/context UI. | Usually application-level references to `visits.id`; no separate table implied by the identifier variable. | Preserve API contracts while aligning names; review each DTO consumer before a broad rename. |
| Visit list/timeline/context reads | `visits/list.php`, `visits/get.php`, `patients/timeline.php`, `visits/prescription-context.php`, and the verified legacy `clinical/encounters-list.php` query visit rows by `visits.id`; the prescription-context request uses `visit_id`. | **Verified Visit reference**, historical PK `BIGINT UNSIGNED`. | Keep one canonical visit identity; preserve route aliases only with explicit response-contract tests. |

## Critical endpoint data-flow determination

| Endpoint | Value producer | Receiver and storage | Lookups/joins | Existing values / rename risk | Safe action now |
|---|---|---|---|---|---|
| `POST /api/patients/referrals.php` | No current checked-in React producer found; `ReferralLetter.tsx` omits the field. The endpoint accepts a caller-supplied value. | `patient_referrals.encounter_id`, `INT UNSIGNED`. | Conditional `SELECT patient_id FROM encounters WHERE id = ...`; no `visits` lookup. The table-existence check is conditional, and subsequent referral reads do not establish the namespace. | No database was queried and no structure-only export was inspected, so stored values cannot be classified. Current checked-in React caller would not break from a rename, but unknown external clients or old builds might. | Leave field/endpoint unchanged during planning. Do not map or backfill. Inventory external callers and establish the ID source before selecting a compatibility period. |
| `POST /api/procedures/payment.php?action=create_order` | No current checked-in form producer found; `ProcedurePayment.tsx` omits the field. Endpoint accepts a caller-supplied value. | `procedure_orders.encounter_id`, `INT UNSIGNED`. | Conditional `SELECT patient_id FROM encounters WHERE id = ...`; no `visits` lookup. Order reads return the stored row but do not prove a parent namespace. | Existing values are unknown without a permitted structure/data source. Current checked-in caller omits it; external or older clients may rely on the request/response field. | Leave field/endpoint unchanged in this analysis. No automatic remapping, FK, or rename. Verify consumers and namespace first. |

## API/frontend contract mismatches to resolve later

1. `DailyProgressNote` sends `visit_id: null` and omits `admission_id`; the
   ward-round screen has an admission context but does not pass its ID.
2. The investigation service sends `encounter_id` although the service's
   `visit_id` field and historical DDL already identify a distinct visit
   relationship.
3. The current vital service does not send visit/idempotency IDs; the
   observation endpoint's patient casing and stored measurement fields do not
   match the apparent service payload.
4. Prescription create/update validates visit ownership, while investigation,
   note, and vital paths do not apply the same check consistently.
5. Legacy route names containing “encounters” often operate on `visits`;
   route naming alone does not establish a second database entity.

## No-go rules

- Never map unknown `encounter_id` values to visits by numeric equality,
  column name, or patient match alone.
- Never infer that a missing `encounters` table means a supplied identifier is
  a visit.
- Never add a FK on an `INT UNSIGNED` child to a historical `BIGINT UNSIGNED`
  parent without first reconciling actual target DDL and data.
- Do not delete the old API field or migration in this documentation-only
  phase.
