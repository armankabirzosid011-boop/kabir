# Clinical Encounter Implementation Plan

## Status and scope

Planning only. No PHP, React, SQL, database, or cPanel changes were made for
this plan. The four decisions in
[ENCOUNTER_DECISIONS.md](./ENCOUNTER_DECISIONS.md) are proposed implementation
baselines, not implemented behavior. Do not generate or approve the final fresh
database schema until the open evidence and policy gates are resolved.

## Repository findings that drive the plan

- Appointment creation/status workflows and visit creation are separate. No
  current appointment-to-visit link or visit idempotency mechanism was found.
- Visit creation is available through the visit form and patient profile; the
  emergency-prescription workflow also creates a visit. These are distinct
  paths that need a shared server-side contract.
- `clinical_notes` can store nullable `visit_id` and `admission_id`. The
  `DailyProgressNote` component currently submits `visit_id: null` and no
  `admission_id`; the ward-round screen does not pass its admission ID to that
  component.
- A separate `ward_rounds` table/API stores ward-round records linked to
  admissions. How that workflow relates to the proposed canonical
  `clinical_notes` progress entry remains to be decided.
- `clinical/notes-create.php` reuses a daily-progress note by patient/date/type
  without including `admission_id` in the lookup. The admission association
  must be included in the future duplicate/update policy so a note for one
  admission cannot be overwritten by another.
- Structured vital rows exist, but the visit form still sends inline
  `vital_signs` JSON. The vital service does not currently send `visit_id` or
  an idempotency key.
- The investigation create endpoint accepts an idempotency key but its
  duplicate lookup is based on patient/test/actor/time rather than matching
  that key. Do not treat it as robust key-based idempotency.
- Normal visit deletion is currently a hard delete. It checks `edit_visit`
  and patient scope, but there is no visit-specific approval or restore flow.
- Referral/procedure `encounter_id` meanings are unresolved. Do not translate
  or constrain them as visit IDs.

## Cross-module relationship audit

Historical types below refer to the checked-in historical DDL at commit
`11a730859d043e7b2c21b247e367f0b83cd2a6e2`; they are not proof of the live
cPanel schema. Current adjunct migration types are separately called out.

| Relationship | Evidence and current behavior | Key type / FK status | Proposed handling |
|---|---|---|---|
| `patients.id` → `appointments.patient_id` | Appointment create requires a patient ID and patient scope. Central appointment schema uses `BIGINT UNSIGNED`. | Historical/core `BIGINT UNSIGNED`; historical FK present. | Preserve patient ownership checks. |
| `patients.id` → `visits.patient_id` | Visit create stores patient ID; patient history/list APIs use it. | Historical `BIGINT UNSIGNED`; explicit historical FK. | Mandatory parent relationship; preserve. |
| `appointments.id` → `visits.appointment_id` | No current column, write, read, or UI contract found. | No current FK or persisted link. Proposed parent type would be `BIGINT UNSIGNED`, matching historical appointment PK. | Add only after policy approval; nullable, indexed, non-unique. |
| `visits.id` → `clinical_notes.visit_id` | Notes API accepts nullable `visit_id`; historical clinical-note DDL links it to visits. Daily progress UI currently sends null. | Historical `BIGINT UNSIGNED`; explicit historical FK; current adjunct admission/actor columns include narrower `INT UNSIGNED`. | Keep nullable where supported; validate patient/visit consistency in API. |
| `visits.id` → `vital_signs.visit_id` | Historical structured vitals DDL has `visit_id`; vitals API accepts it. The current React vital service omits it. | Historical `BIGINT UNSIGNED`; explicit historical FK. | Optional for measurements not tied to a visit; validate patient/visit consistency. |
| `visits.id` → `prescriptions.visit_id` | Prescription service/API uses visit ID; the historical prescription DDL includes it. | Historical `BIGINT UNSIGNED`; explicit historical FK. | Preserve; add/retain ownership validation. |
| `visits.id` → `investigations.visit_id` | Historical DDL includes it; create endpoint writes it when supplied but does not validate visit ownership. | Historical `BIGINT UNSIGNED`; explicit historical FK. | Validate supplied visit belongs to supplied patient before accepting. Keep separate unresolved `encounter_id`. |
| `patients.id` → `clinical_notes`, `vital_signs`, `prescriptions`, `investigations`, `admissions`, `invoices` | Historical core DDL and current API patient checks support these patient relationships. | Historical core keys generally `BIGINT UNSIGNED`; explicit historical FKs. | Preserve patient scope and referential integrity. |
| `patients.id` → `beds.current_patient_id` | Bed assignment/discharge updates patient occupancy. | Historical `BIGINT UNSIGNED`; explicit historical FK with `ON DELETE SET NULL`. | Preserve; do not treat bed occupancy as an admission link. |
| `admissions.id` → `clinical_notes.admission_id` | Notes API accepts and validates admission ownership when supplied. DailyProgressNote currently omits it. | Historical/current adjunct column declared `INT UNSIGNED` in places, while historical admission PK is `BIGINT UNSIGNED`; no consistent FK. | Resolve type before adding FK; pass admission ID from inpatient workflow. |
| `admissions.id` → `ward_rounds.admission_id` | `ward-round/001_ward_round.sql` defines it; save API validates the admission belongs to the patient. | DDL `BIGINT UNSIGNED`; application-level relationship, no FK evidenced in that DDL. | Preserve existing workflow during transition; decide relationship to `clinical_notes`. |
| `admissions.id` → `vital_signs`, `prescriptions`, `investigations`, procedure orders | APIs/migrations use optional admission fields. Several current adjunct columns are `INT UNSIGNED`; historical parent ID is `BIGINT UNSIGNED`. | Application-level links; no consistent FK. | Validate patient/admission consistency and reconcile signedness/width before FK work. |
| `admissions` → `beds` | Admission stores `ward`/`bed_number`; assignment API resolves a bed ID but persists a bed-number string. | No `admissions.bed_id` FK; `beds.id` is historical `BIGINT UNSIGNED`. | Do not invent a direct FK in this change. A stable bed link needs a separate decision. |
| `users.id` → `visits.created_by` and clinical actors | Historical DDL uses user identity for creator/audit fields. | Historical `BIGINT UNSIGNED`; explicit core FKs where defined. | Keep user identity separate from profile identity. |
| `doctor_profiles.id` → appointment/visit doctor profile fields | Current application resolves doctors through profile IDs; historical user IDs remain a distinct namespace. | Profile PK and main profile links are `BIGINT UNSIGNED`; some adjunct actor fields are `INT UNSIGNED`. Not all links have FKs. | Never substitute `users.id` for `doctor_profiles.id`; validate through the existing identity helpers. |
| `invoices.id` → `invoice_items.invoice_id`, `payment_invoices.invoice_id` | Historical finance DDL defines item/payment allocation relationships. Current appointment/procedure/investigation finance connectors also carry invoice IDs. | Historical core IDs `BIGINT UNSIGNED` with FKs in core DDL; several current connector fields use `INT UNSIGNED` without FKs. | Inventory every active connector and reconcile types before adding constraints. |
| `payments.id` ↔ `invoices.id` | Historical `payment_invoices` is the explicit allocation junction. Current code also has appointment/procedure/investigation financial link tables. | Historical junction IDs `BIGINT UNSIGNED`; adjunct link fields can be `INT UNSIGNED`, with no consistent FK. | Preserve allocation semantics; do not infer a direct visit-payment relationship. |
| `patient_referrals.encounter_id`, `procedure_orders.encounter_id`, `investigations.encounter_id`, `patient_medical_history.encounter_id` | APIs/migrations persist optional `INT UNSIGNED` values. Referral/procedure APIs conditionally query `encounters`; no DDL or current React caller establishes the ID namespace. | No verified FK to `visits`; values may be another or obsolete namespace. | Keep unresolved and separate; no remapping, FK, or migration until proven. |

### Relationship-by-relationship operational matrix

The “type” column describes historical/core or current migration evidence, not
the live cPanel schema. Where no FK is shown, do not infer cascade behavior
from query names. Endpoint/UI paths are the current code paths to validate in
an approved implementation.

| Parent PK → child field | Type / requiredness | FK vs application evidence | Current delete/update behavior | API and frontend dependencies |
|---|---|---|---|---|
| `patients.id` → `visits.patient_id` | `BIGINT UNSIGNED` → `BIGINT UNSIGNED`; required | Explicit historical FK; current patient-scope checks | Historical FK says patient delete cascades; visit API currently hard-deletes visits independently | `api/visits/create.php`, `api/visits/list.php`; `VisitPage.tsx`, `PatientProfile.tsx`, `EmergencyPrescription.tsx` |
| `users.id` → `visits.created_by` | `BIGINT UNSIGNED` → nullable `BIGINT UNSIGNED`; optional actor | Explicit historical FK | Historical FK uses `ON DELETE SET NULL`; current visit creation records actor | `api/visits/create.php`; visit create forms |
| `doctor_profiles.id` → `visits.responsible_doctor_profile_id` | `BIGINT UNSIGNED` → nullable `BIGINT UNSIGNED`; optional | Current application-level relationship, no FK in attribution migration | API validates/selects profile; no FK delete behavior established | `api/visits/create.php`, doctor identity helpers; `VisitPage.tsx`, visit form |
| `patients.id` → `appointments.patient_id` | `BIGINT UNSIGNED` → `BIGINT UNSIGNED`; required for current booking workflow | Historical FK; appointment service validates actor/patient scope | Historical FK action must be confirmed before new schema; status updates do not alter patient ID | `api/appointments/create.php`, central appointment service; appointment booking/payment screens |
| `patients.id` → `clinical_notes.patient_id`, `vital_signs.patient_id`, `prescriptions.patient_id`, `investigations.patient_id`, `admissions.patient_id`, `invoices.patient_id` | Historical core parent/child IDs generally `BIGINT UNSIGNED`; patient field is required in core clinical records, while some payment links may be nullable | Explicit historical core FKs; current APIs also perform patient existence/scope checks inconsistently by module | Historical FK actions vary by table; verify each before adopting. No visit soft-delete may remove patient-owned children. | Clinical, admission, and finance APIs; patient timeline/profile, ward, prescription, investigation, and billing screens |
| `patients.id` → `payments.patient_id` | Historical `BIGINT UNSIGNED` to nullable `BIGINT UNSIGNED` | Explicit historical FK | Historical `ON DELETE SET NULL`; verify target schema and retain transaction/audit history | Payment APIs and patient billing screens |
| `appointments.id` → proposed `visits.appointment_id` | Proposed `BIGINT UNSIGNED` → nullable `BIGINT UNSIGNED`; optional | No current field/FK/write; proposed only | No behavior today. Future status changes must not delete an existing visit. No uniqueness until cardinality is decided. | No current UI/API link found; future appointment consultation action and shared visit-create API |
| `appointments.id` → optional `prescriptions.appointment_id`, `investigations.appointment_id`, `procedure_orders.appointment_id` and appointment financial links | Historical appointment PK `BIGINT UNSIGNED`; current module migrations include `INT UNSIGNED` optional links | Application-level connector fields; FK not consistently declared and types may mismatch | No visit-driven delete behavior; preserve separate appointment/billing semantics | Prescription, investigation and procedure APIs; `AppointmentPayment.tsx`; appointment finance APIs |
| `visits.id` → `clinical_notes.visit_id` | `BIGINT UNSIGNED` → nullable `BIGINT UNSIGNED`; optional | Explicit historical FK | Historical `ON DELETE SET NULL`; proposed soft-delete leaves value untouched | `api/clinical/notes-create.php`, `notes-update.php`, `notes-list.php`; `DailyProgressNote.tsx` currently sends null |
| `admissions.id` → `clinical_notes.admission_id` | Historical parent `BIGINT UNSIGNED`; current adjunct column includes `INT UNSIGNED`; nullable | Current API-level validation in note create, no consistent FK | No guaranteed referential action; proposed note remains after admission/visit changes | `api/clinical/notes-create.php`; `DailyProgressNote.tsx`, WardRound SOAP drawer |
| `visits.id` → `vital_signs.visit_id` | `BIGINT UNSIGNED` → nullable `BIGINT UNSIGNED` historically | Explicit historical FK | Historical `ON DELETE SET NULL`; proposed soft-delete keeps relationship | `api/vitals/create.php`, `clinical/observations-create.php`; `services/vitals.ts`, VisitForm |
| `admissions.id` → `vital_signs.admission_id` | Historical parent `BIGINT UNSIGNED`; current migration declares `INT UNSIGNED`; nullable | Application-level; no compatible FK evidenced | No guaranteed referential action | Vitals create/list APIs; inpatient vitals and ward-round workflows |
| `visits.id` → `prescriptions.visit_id` | `BIGINT UNSIGNED` → nullable `BIGINT UNSIGNED` historically | Explicit historical FK; create/update API checks visit patient | Historical `ON DELETE SET NULL`; proposed soft-delete keeps relationship | `api/prescriptions/create.php`, `update.php`; `services/prescriptions.ts`, VisitPage, EmergencyPrescription |
| `admissions.id` → `prescriptions.admission_id` | `BIGINT UNSIGNED` → current migration `INT UNSIGNED NULL` | Application-level; no compatible FK evidenced | No guaranteed referential action | Prescription API create/action; inpatient prescription workflows |
| `visits.id` → `investigations.visit_id` | `BIGINT UNSIGNED` → nullable `BIGINT UNSIGNED` historically | Explicit historical FK; current create endpoint lacks visit/patient validation | Historical `ON DELETE SET NULL`; proposed soft-delete keeps relationship | `api/investigations/create.php`, clinical orders API; `services/investigations.ts`, InvestigationTracker |
| `admissions.id` → `investigations.admission_id` | `BIGINT UNSIGNED` → current migration `INT UNSIGNED NULL` | Application-level; no compatible FK evidenced | No guaranteed referential action | Investigation create/update APIs; investigation tracker and ward workflows |
| `admissions.id` → `ward_rounds.admission_id` | `BIGINT UNSIGNED` → `BIGINT UNSIGNED NULL`; optional | Current DDL and save validation; no FK in ward-round DDL | Save API validates patient/admission; no database delete action | `api/ward-round/save.php`, `ward-round/001_ward_round.sql`; WardRound page |
| `patients.id` → `beds.current_patient_id` | `BIGINT UNSIGNED` → nullable `BIGINT UNSIGNED` | Explicit historical FK | Historical `ON DELETE SET NULL`; discharge clears bed assignment | Admission create/discharge APIs; bed-management and ward-round screens |
| `admissions.id` → bed | Admission stores ward/bed-number strings; no `bed_id` | No FK; application copies bed number and updates `beds.current_patient_id` | Discharge clears bed by bed number/patient; no direct admission-bed constraint | `api/admissions/create.php`, `discharge.php`; admission and bed UI |
| `patients.id` → `patient_referrals.patient_id` | Historical/current adjunct includes `INT UNSIGNED`; required in endpoint | Application-level; type conflicts with historical patient PK; no FK | Referral rows are not proven to cascade with patient deletion | `api/patients/referrals.php`; `ReferralLetter.tsx` |
| Unknown parent → `patient_referrals.encounter_id` | `INT UNSIGNED NULL`; optional | Conditional query to `encounters`; no DDL, no FK, no current UI producer | No relationship behavior established | `api/patients/referrals.php`; current ReferralLetter omits field |
| Unknown parent → `patient_medical_history.encounter_id` | `INT UNSIGNED NULL`; optional | API stores/reads it without parent lookup; no DDL evidence maps it to visits | No relationship behavior established | `api/patients/history.php`, `overview.php`; generic patient-history forms |
| Unknown parent → `procedure_orders.encounter_id` | `INT UNSIGNED NULL`; optional | Conditional query to `encounters`; no DDL, no FK, no current UI producer | No relationship behavior established | `api/procedures/payment.php`; current ProcedurePayment omits field |
| Unknown parent → `investigations.encounter_id` | `INT UNSIGNED NULL`; optional, stored alongside `visit_id` | Current migration/API field; no parent validation or namespace proof | No relationship behavior established | `api/investigations/create.php`; investigation service serializes `encounterId`, with no current caller passing it found |
| `procedure_orders.id` → procedure invoice/payment connector fields | Connector IDs include `INT UNSIGNED`; procedure order/finance core key types need target-schema confirmation | Application-level finance links; no consistent FK | Payment/invoice transactions must remain independently auditable | Procedure payment and finance APIs; `ProcedurePayment.tsx` |
| `invoices.id` → invoice items/payment junction | `BIGINT UNSIGNED` core IDs historically; required junction fields | Explicit historical core FKs; current adjuncts may use `INT UNSIGNED` | Historical action must be checked per constraint; adjunct action generally not declared | Invoice/payment APIs and financial screens |
| `payments.id` ↔ `invoices.id` | Historical junction uses `BIGINT UNSIGNED`; many-to-many allocation | Historical explicit junction; other module links application-level | No visit-driven delete/update behavior; reconcile each current connector | Payment/allocation APIs, AppointmentPayment, ProcedurePayment |

### Delete/update semantics observed

- Historical core FKs include cascade behavior for several patient/visit child
  relationships and `SET NULL` for some optional links. Verify the exact
  deployed DDL before any migration; historical actions are not production
  evidence.
- The reviewed historical core FK clauses do not specify `ON UPDATE`; their
  referential update behavior therefore follows the MySQL/MariaDB default
  (`RESTRICT`/`NO ACTION`), not `ON UPDATE CASCADE`. Current adjunct
  relationships without an FK have no database-enforced update/delete action.
- Current adjunct migrations often omit FKs, so application code is the only
  enforced relationship.
- The proposed visit soft delete is an update to the visit row. It must not
  delete or null child `visit_id` values. Physical deletion must not be used by
  the normal API.
- Existing patient archive and clinical-note soft-delete patterns are
  application-level patterns, not a visit restore implementation.

## Ordered implementation phases

| Phase | Work and dependencies | Safe rollback / data protection |
|---|---|---|
| 0. Review and close policy gates | Review this plan; decide appointment cardinality, ward-round representation, deletion approval/restore rules, patient-visible deleted history, and the unknown legacy ID sources. Inventory any external API clients. | No changes to roll back. Stop if ID namespaces or authorization policy remain unclear. |
| 1. Additive schema design and validation | After approval, design a forward-only migration and fresh-schema additions for nullable `visits.appointment_id`, soft-delete metadata, and any approved deletion-request workflow. Add only indexes justified by list/lookup queries. Reconcile all proposed FKs against actual parent key width and signedness. Do not add a unique appointment constraint. | Test against a disposable MariaDB 10.11-compatible database and restore a backup before deployment. Use idempotent additive DDL. If partially applied, fix and rerun; do not drop columns or records during rollback. Older code should ignore additive columns. |
| 2. Canonical visit API and appointment linkage | Extend the shared visit create/update path to accept optional `appointment_id`; validate patient scope, appointment ownership, eligible status, and doctor-profile consistency. Preserve walk-in/emergency creation with no appointment. Use a request idempotency token to prevent retry-created duplicate visits; do not use appointment uniqueness as a substitute. Keep visit creation server-side and reuse the API from all forms. | Deploy API support before UI. On rollback, clients stop sending the optional field; leave persisted nullable links intact. Do not delete visits created from appointments. |
| 3. Appointment-to-consultation UX | Add a deliberate “start/record visit” action from an eligible appointment, carrying the patient and appointment IDs. Define handling for cancelled/rejected/no-show appointments and for cancellation after a visit exists. Appointment idempotency is not visit idempotency. | Revert the UI action while retaining backend compatibility and visit rows. Do not unlink or delete existing visits automatically. |
| 4. Inpatient progress and ward rounds | Pass verified `admission_id` to progress-note APIs. Validate admission and patient match. Create a visit only for a distinct clinical assessment; daily progress remains a `clinical_notes` row. Include admission identity in daily-note duplicate/reuse checks. Decide whether `ward_rounds` is an operational parent, an alternate legacy representation, or a read-only record before consolidating writes. Validate admission ownership for prescriptions, investigations, and vital observations. | Add support without removing existing `ward_rounds` records/routes. If new note creation is rolled back, preserve both note and ward-round rows; do not attempt destructive backfill or deduplication. |
| 5. Structured vital-sign transition | Update forms/services and API adapters so new measurements are written once to `vital_signs`. Keep `visits.vital_signs` readable for historical data; do not backfill or dual-write. Preserve compatible request/response shapes only at the API boundary. Add a server-enforced idempotency key and unique non-null key index after confirming key scope; do not deduplicate on equal values alone. | Feature-flag or revert the new writer while retaining structured rows. Do not remove the legacy JSON column. Maintain explicit reader behavior for both old snapshots and new structured records. |
| 6. Legacy `encounter_id` disposition | Determine all API consumers and the provenance of each stored value. If and only if a field is proven to contain `visits.id`, introduce an explicit `visit_id` contract; temporarily read the old alias, validate ownership, and instrument usage before deprecation. If it is another namespace, retain that meaning or remove only after caller approval. | Do not backfill unknown IDs. Keep the existing API field during the compatibility period. Rollback restores the old input handling; never reinterpret an unknown value as a visit ID. |
| 7. Visit soft delete, approval, audit, restore | Replace hard delete with a reasoned request/approval or authorized soft-delete flow. Add scoped request/approval/restore permissions, prevent self-approval if approval is required, record actor/reason/timestamps, and log to the existing audit system. Filter normal visit lists; expose tombstones only through authorized history/audit views. Keep child records and their IDs untouched. | Disable deletion/restore endpoints behind a feature flag if a release fails. Retain tombstones and audit/request rows. Do not roll back to an endpoint that hard-deletes visits; restore only by the approved restore path or verified backup recovery. |
| 8. Verification and staged release | Execute the approved test matrix; test fresh schema and additive migration on the supported MariaDB version, API contracts, authorization, duplicate submissions, timeline behavior, and rollback on staging. Confirm backup restoration before cPanel deployment. | Stop rollout on any schema/type mismatch or failed restore drill. Keep migrations additive and preserve data; no live cPanel operation is part of this plan. |

## Appointment lifecycle requirements

1. Booking/confirmation currently creates or updates an appointment only; it
   does not create a visit.
2. Visit creation is currently a separate action. The emergency prescription
   flow is an additional visit-creation path.
3. There is no current persisted appointment-to-visit relationship, so current
   code cannot prevent duplicate visits by appointment.
4. The proposed endpoint must require an existing patient and verify any
   supplied appointment belongs to that patient. Doctor profile identity must
   remain distinct from `users.id`.
5. A cancelled, rejected, or no-show appointment should not start a new visit
   through the appointment workflow. A visit already created must remain a
   clinical record if appointment status later changes; require explicit
   reconciliation rather than cascading deletion.
6. No repository evidence establishes one-to-one cardinality. Permit multiple
   visits unless the product owner approves a stronger rule based on clinical
   workflow evidence.
7. Walk-in and emergency visits remain valid without an appointment.

## Inpatient workflow requirements

- Admission creation currently creates an admission and updates bed/patient
  state; it does not create a visit.
- Bed assignment stores the selected bed's number on the admission and sets
  `beds.current_patient_id`; the admission has no evidenced `bed_id` FK.
- Ward-round save validates patient/admission ownership and stores a
  `ward_rounds` row. The separate SOAP drawer writes `clinical_notes`, but
  currently omits `admission_id` and sets `visit_id` to null.
- A distinct assessment may create one visit and link it to the active
  admission when supported. A daily progress note should not create a visit.
- New child-record APIs must validate that the admission belongs to the
  patient and must reconcile `INT UNSIGNED` adjunct columns against the
  historical `BIGINT UNSIGNED` admission key before FK enforcement.
- Discharge updates admission/bed/patient status; it should not delete visits,
  notes, prescriptions, or investigations.

## Vital-sign compatibility requirements

- Structured fields evidenced in the historical/current APIs include systolic
  and diastolic BP, pulse, temperature, oxygen saturation, respiratory rate,
  weight, and height, with record time/actor and optional visit/admission
  links.
- Visit-form data is currently sent as inline `vital_signs` JSON. The
  structured vital service sends patient and measurements but not visit ID or
  idempotency key. A separate observations endpoint accepts a visit ID but
  currently inserts no measurement values.
- Existing JSON remains readable and must not be treated as a second writer
  after cutover. New writes go to the structured table once.
- Historical JSON must remain available to authorized readers; do not silently
  migrate, flatten, or overwrite it.
- The existing idempotency lookup is not sufficient by itself: current UI
  does not send the key, and the migration does not establish a unique
  database constraint. Define a scoped request key before enabling retries.

## Visit deletion and audit requirements

- Current delete is hard-delete behavior guarded by `edit_visit` and patient
  scope; neither condition is sufficient for a future deletion/approval policy.
- Proposed access model: a clinician with patient scope and an explicit
  `request_visit_deletion` permission may submit a reason. If approved
  deletion is selected, a separate authorized records custodian/administrator
  with `approve_visit_deletion` reviews it; prohibit self-approval. These are
  proposed permissions, not current grants.
- Record requester, reviewer, reason, timestamps, decision, and restoration
  actor/time. Existing `logAudit()` is useful but should not be the only
  durable store for pending approvals or restoration state.
- Normal visit lists omit soft-deleted visits. Authorized audit/clinical
  history should show a tombstone. Linked child rows remain intact and visible
  only under their existing patient and clinical permissions; user-facing
  presentation must make the deleted parent status clear.
- Restoration should be restricted to the same records authority, preserve
  the original visit/child identifiers, record a restoration reason, and
  restore list visibility without rewriting child records.

## High-risk gates

1. Never map `encounter_id` to `visit_id` by field name alone.
2. Never create an appointment uniqueness constraint without cardinality
   evidence.
3. Never conflate `users.id` with `doctor_profiles.id`.
4. Never add FKs until signedness/width and orphan data have been validated
   against the actual target structure.
5. Do not use cascade delete for clinical children; the soft-delete design
   must preserve records.
6. Do not use the historical commit as proof of the current production schema.
7. Do not connect to cPanel or execute SQL until implementation is approved.
