# Clinical Encounter Decisions

## Status

This document records the proposed planning baseline for implementation review.
It does not describe implemented behavior, approve a database migration, or
authorize application changes. The current application still has the gaps and
legacy behavior documented below and in the related audit files.

## Proposed planning baseline

### A. Canonical encounter

- `visits` is the sole canonical clinical encounter table; do not create an
  `encounters` table or a second encounter master.
- Every clinical visit must belong to one patient.
- A visit may optionally reference an appointment. The current application
  does not persist this relationship.
- Do not add a unique constraint to `visits.appointment_id`: repository
  evidence does not establish whether one appointment can produce multiple
  visits.
- Walk-in and emergency visits may have no appointment.

### B. Inpatient documentation

- A distinct clinical assessment creates a `visits` row.
- A daily ward-round/progress entry is a `clinical_notes` record, not a new
  visit.
- Link progress notes to the patient and, where supported by the workflow, to
  the relevant admission and visit.
- Do not make admission or visit links mandatory until the current workflows
  can reliably provide and validate them.
- Existing `ward_rounds` records are not to be deleted or silently reclassified.
  Their relationship to `clinical_notes` needs a compatibility design.

### C. Vital signs

- The structured `vital_signs` table is the source of truth for new
  measurements.
- Existing `visits.vital_signs` JSON remains readable as historical/legacy
  data.
- Do not dual-write new observations into both representations.
- Audit and adapt existing API payloads and React forms before changing their
  contracts. Do not silently backfill or discard historical measurements.

### D. Visit deletion

- Normal application workflows must not hard-delete clinical visits.
- Plan a soft-delete and audit-trail workflow after reviewing existing
  authorization and audit conventions.
- A deletion reason and deleting-user/timestamp metadata are proposed. A
  separate pending-approval status or request table depends on the final
  approval policy.
- Never cascade-delete clinical notes, prescriptions, investigations, or
  vital-sign rows when a visit is soft-deleted.
- Specify authorized restoration and visibility rules before implementation.

## Evidence-based current behavior

- Historical DDL defines `visits` and clinical child tables, but it does not
  establish the meaning of every current `encounter_id` field.
- `public_html/api/patients/referrals.php` and
  `public_html/api/procedures/payment.php` conditionally query a table named
  `encounters` to check a supplied identifier's patient. No `encounters` DDL
  was found in the repository or the reviewed historical commit. Do not
  reinterpret these fields as `visits.id`.
- The checked-in React callers for those two endpoints do not send
  `encounter_id`. No live database or existing records were inspected, so the
  namespace of any stored values is unknown.
- Investigations accept both `visit_id` and `encounter_id`; the former is
  supported by historical DDL as a visit relationship, while the latter is
  optional, `INT UNSIGNED`, and not validated against a parent table by the
  create endpoint.
- Appointment creation/status handling does not create or link a visit.
  Visits are created separately; the emergency prescription workflow creates
  a visit explicitly. The current application has no visit-to-appointment
  duplicate prevention.
- The daily progress note component currently sends `visit_id: null` and does
  not send `admission_id`. The separate ward-round workflow persists a
  `ward_rounds` record with an admission relationship.
- The current visit-delete endpoint performs a hard delete after permission
  and patient-scope checks. There is no visit restore path. Existing patient
  archive and clinical-note soft-delete flows provide patterns, but neither
  implements visit deletion.
- Current `visits.id` and the main historical clinical keys are
  `BIGINT UNSIGNED`. Several current adjunct migrations declare related
  identifiers as `INT UNSIGNED`; see
  [ENCOUNTER_SCHEMA_REQUIREMENTS.md](./ENCOUNTER_SCHEMA_REQUIREMENTS.md).

## Unresolved decisions and evidence gates

1. **Appointment cardinality:** Confirm whether one appointment may generate
   multiple visits. Until then, the proposed link must be nullable and
   non-unique.
2. **Legacy `encounter_id` namespace:** Identify external clients and any
   structure-only source that establishes what values in referrals,
   procedures, investigations, and patient history mean. No field may be
   renamed, migrated to `visit_id`, or given a visits FK before that proof.
3. **Ward-round representation:** Decide whether `ward_rounds` remains a
   distinct workflow record, becomes a source for `clinical_notes`, or is
   retained read-only while new progress entries use `clinical_notes`.
4. **Admission/visit linkage:** Decide when a progress note must link to an
   admission, when it may link to a visit, and how the UI selects those IDs.
5. **Deletion approval:** Decide whether visit deletion is direct for a
   tightly scoped permission or requires independent approval. If approval is
   required, define reviewer authority, denial/reason retention, and
   self-approval prevention.
6. **Restoration and visibility:** Approve which roles may restore a visit and
   how authorized clinical history, child records, patient-visible views, and
   audit views represent a deleted visit.
7. **Vital compatibility:** Confirm the transitional request/response
   contract for clients that currently send inline JSON or omit visit and
   idempotency IDs.

## Approval gate

Do not implement code, change endpoints, alter tables, or produce/approve the
final import schema from this planning document alone. Obtain review of the
implementation plan and resolve the evidence gates above first.
