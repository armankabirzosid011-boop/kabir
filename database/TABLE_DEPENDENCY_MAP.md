# Table dependency map

## Evidence status

This map distinguishes explicit foreign keys from application-level joins and unresolved associations. Historical base DDL was recovered from local Git history at commit `11a730859d043e7b2c21b247e367f0b83cd2a6e2` (`server-data/migrations/001_schema.sql`, `003_auth_conversion.sql`, `004_staff_registration_fixes.sql`). These files were later deleted and do **not** confirm the currently deployed schema. Current module migrations often add columns without FKs and several use INT references to historically BIGINT parent IDs.

The exact core-column evidence and conflicts are detailed in [MISSING_CORE_SCHEMA_ANALYSIS.md](./MISSING_CORE_SCHEMA_ANALYSIS.md). No import order is approved until the deployed structure or an authoritative structure-only export is reviewed.

## Proposed canonical clinical encounter

The current planning baseline proposes `visits` as the only clinical
encounter master; do not create an `encounters` table. This is not yet
implemented in application code. Encounter-named routes/DTOs may be
compatibility artifacts, but persisted `encounter_id` values are not all
verified to mean `visits.id`.

```text
patients.id ── visits.patient_id
users.id ── visits.created_by
doctor_profiles.id ── visits.responsible_doctor_profile_id
                    (application-level; no FK declared by current attribution DDL)

visits.id ── clinical_notes.visit_id
visits.id ── vital_signs.visit_id
visits.id ── prescriptions.visit_id
visits.id ── investigations.visit_id

appointments.id ──? visits.appointment_id
                    (proposed optional relationship; no current column or FK)
```

The patient/user parent links and four core visit-child FKs are explicitly
defined in the recovered base DDL (the four visit-child FKs are nullable and
use `ON DELETE SET NULL`). The responsible-doctor relationship is
application-level. The optional appointment link is a proposed design only;
the application currently does not persist it. It must remain non-unique
unless evidence establishes one-appointment/one-visit cardinality.

The patient-history, referral, procedure, and investigation
`encounter_id` columns remain **unresolved identifiers**, not visit edges.
Current APIs/migrations use `INT UNSIGNED`; no `encounters` DDL or verified
producer/value source was found. Do not show these columns as relationships
to `visits`, add a visit FK, or map values until their namespace is proven.

There is no current `appointments`-to-`visits` or `admissions`-to-`visits`
relationship. Appointment-to-visit behavior and inpatient visit granularity
remain decisions; do not infer a link from workflow names.

## Explicit foreign keys

### Historical core DDL only

These are constraints literally declared by the historical base DDL, not confirmation that they exist in the current database.

```text
users
  ├── users.approved_by (self-reference)
  └── user_sessions.user_id

users ── patients.created_by
patients ── patient_login.patient_id
users ── patient_login.approved_by

patients ── appointments.patient_id
users ── appointments.doctor_id
users ── appointments.created_by

patients ── visits.patient_id
users ── visits.created_by
patients ── clinical_notes.patient_id
visits ── clinical_notes.visit_id
users ── clinical_notes.created_by

patients ── admissions.patient_id
users ── admissions.admitting_doctor
users ── admissions.created_by

patients ── prescriptions.patient_id
visits ── prescriptions.visit_id
users ── prescriptions.created_by
prescriptions ── prescription_medications.prescription_id

patients ── investigations.patient_id
visits ── investigations.visit_id
users ── investigations.ordered_by
investigations ── investigation_results.investigation_id
users ── investigation_results.recorded_by

patients ── invoices.patient_id
users ── invoices.created_by
invoices ── invoice_items.invoice_id
patients ── payments.patient_id
users ── payments.received_by

patients ── beds.current_patient_id
patient_login ── patient_sessions.patient_login_id
admin_accounts ── admin_sessions.admin_id
```

### Current module DDL

The current checkout explicitly declares the following notable FK groups. They are DDL facts only; core-parent compatibility is still unverified.

```text
admin_roles ── admin_role_permissions, admin_account_roles, user_roles
admin_permissions ── admin_role_permissions, admin_permission_overrides,
                     user_permission_overrides

users ── doctor_profiles.user_id
doctor_profiles ── doctor_chambers
doctor_profiles ── doctor_schedules, doctor_schedule_exceptions
doctor_chambers ── doctor_schedules, doctor_schedule_exceptions

doctor_cvs ── doctor_cv_qualifications, doctor_cv_experience,
              doctor_cv_publications, doctor_cv_awards,
              doctor_cv_memberships

app_navigation_sections ── app_navigation_items

clinic_gallery_categories ── clinic_gallery_images
users ── homepage_announcements.created_by / updated_by
users ── classroom_students.user_id, classroom_resources.uploaded_by,
         classroom_announcements.created_by, classroom_exam_schedules.created_by
classroom_courses ── classroom_modules, classroom_lessons,
                     classroom_enrollments, classroom_announcements,
                     classroom_class_schedules
classroom_modules ── classroom_lessons
classroom_lessons ── classroom_resources, classroom_lesson_progress,
                     classroom_class_schedules
classroom_students ── classroom_enrollments, classroom_quiz_attempts
classroom_enrollments ── classroom_lesson_progress
classroom_quizzes ── classroom_quiz_questions, classroom_quiz_attempts
classroom_quiz_questions ── classroom_quiz_options
classroom_quiz_attempts ── classroom_quiz_student_answers
classroom_quiz_questions ── classroom_quiz_student_answers
classroom_quiz_options ── classroom_quiz_student_answers (nullable option)
```

The historical `users.approved_by -> users.id` self-FK is declared in `11a7308:server-data/migrations/003_auth_conversion.sql`. Current module FK sources include `public_html/api/admin/001_central_admin.sql`, `auth/002_central_rbac.sql`, `doctor-profiles/002_chambers.sql`, `doctor-profiles/003_central_doctor_identity.sql`, `appointments/012_appointment_scheduling.sql`, `doctor-cv/schema.sql`, `clinic-gallery/001_create_clinic_gallery.sql`, `announcements/schema.sql`, `navigation/001_create_navigation.sql`, and `public_html/api/admin/install-classroom.php`.

Important exclusions: `user_roles.user_id`, `user_permission_overrides.user_id`, `admin_account_roles.account_id`, and `admin_permission_overrides.account_id` have no FK in their current DDL. Several are intentionally polymorphic or rely on absent core definitions. Do not depict those query/account associations as declared constraints.

## Application-level query relationships

The following links are evidenced by PHP joins, validation queries, and insert/update workflows. They are **not** claimed as FKs unless listed above.

```text
users.id
  ├── patient_login.approved_by and staff/admin actor fields
  ├── appointments.doctor_id / created_by
  ├── visits.created_by; clinical_notes.created_by
  ├── admissions.admitting_doctor / created_by
  ├── prescription authors/approvers/signers
  ├── investigation ordering/result actors
  ├── invoice/payment receivers and audit actors
  └── classroom authors, staff identities and session owners

patients.id
  ├── patient_login.patient_id
  ├── appointments.patient_id; visits.patient_id
  ├── admissions.patient_id; beds.current_patient_id
  ├── clinical_notes.patient_id; prescriptions.patient_id
  ├── investigations.patient_id; invoices.patient_id; payments.patient_id
  └── history, referrals, handover, advice, submissions and video recommendations

appointments.id
  ├── status history and notification records
  ├── appointment financial link / invoice references
  └── patient and doctor identity checks
  └──? visits.appointment_id (proposed only; not currently persisted)

admissions.id
  ├── clinical_notes.admission_id; prescriptions.admission_id
  ├── investigation/admission and medication-administration links
  ├── copied ward/bed_number values
  ├── ward_rounds.admission_id (DDL/application-level; no FK evidenced)
  └── discharge summaries

visits.id
  ├── clinical_notes.visit_id; prescriptions.visit_id
  ├── investigations.visit_id; medication-administration.visit_id
  ├── vital_signs.visit_id
  └── legacy routes labelled encounters (create/list actually use visits)

patient_medical_history.encounter_id
patient_referrals.encounter_id
procedure_orders.encounter_id
investigations.encounter_id
  └── unresolved; not currently mapped to visits

prescriptions.id ── prescription medication/event/administration rows
investigations.id ── result/sample/event/version and financial-link rows
invoices.id ── invoice items, allocations, receipts, refunds, module links
payments.id ── allocations, receipts, refunds
```

### Unverified or conflicting relationships

- **Doctor identity:** historical/current legacy `doctor_id` fields identify `users.id`; `doctor_profile_id`, `responsible_doctor_profile_id`, `ordering_doctor_profile_id`, `prescribing_doctor_profile_id`, and `signing_doctor_profile_id` identify `doctor_profiles.id`. Do not conflate them. Appointment and clinical-attribution additions are generally BIGINT, while some payment adjunct fields named `doctor_id` are INT.
- **Encounter identity:** the planning baseline makes `visits` the sole canonical encounter table. `clinical/encounters-create.php` and `encounters-list.php` read/write `visits`; these route names do not establish another table. By contrast, `patients/referrals.php` and `procedures/payment.php` conditionally query a physical `encounters` table and persist the supplied value. No DDL or verified caller establishes that value as a visit ID. Patient history, investigations, referrals, and procedures retain separate `encounter_id` fields whose namespaces are unresolved.
- **ID widths:** historical core primary/foreign IDs are predominantly BIGINT UNSIGNED. Patient, user, appointment, admission, invoice, prescription, investigation, visit, event and payment adjuncts often declare INT UNSIGNED links. These type mismatches must be reconciled before declaring new FKs.
- **No declared FK in many current adjuncts:** current clinical, financial, appointment-event, and investigation-event migrations frequently create indexes but no FK. Query relationships are not enough to infer delete behavior or safely add constraints.
- **Clinical note revisions:** `clinical_note_revisions.clinical_note_id` is INT UNSIGNED, while historical clinical note IDs are BIGINT UNSIGNED.
- **Financial links:** e.g. `appointment_financial_links.appointment_id`, `payment_allocations.payment_id`, `invoice_id`, and `financial_receipts.patient_id` are INT UNSIGNED although their historical parent keys are BIGINT UNSIGNED.
- **Patient mobile:** `patients.phone` is non-unique in historical DDL and only duplicate-checked in PHP; `patient_login.phone` is historically unique. Do not infer patient-level phone uniqueness without the policy confirmation described in the analysis report.
- **Authentication identities:** `users`, `admin_accounts`, `patient_login`, their three legacy session tables, and centralized `auth_sessions` coexist. Current endpoints still use legacy session structures; schema consolidation must not remove one based only on the newer table's existence.

## Missing parent definitions and naming gaps

| Name | Status |
|---|---|
| `users`, `patients`, `patient_login`, `appointments`, `visits`, `clinical_notes`, `admissions`, `prescriptions`, `investigations`, `invoices`, `payments` | Base DDL absent from current checkout; historical base DDL exists at commit `11a7308`, but current compatibility is unresolved. |
| `encounters` | No DDL found and no table is proposed. Two APIs conditionally query it, but the identifier namespace is unresolved; do not redirect them to `visits` until the supplied value is proven to be a visit ID. |
| `visits.vital_signs` | Directly inserted by current visits API; no column DDL found in historical base or current visit migration. |
| `investigations.result`, `investigations.result_date` | Directly written by current result API; absent from recovered base and current investigation migration. |
| `payments.status` | Queried/written by current financial APIs; absent from recovered base and current financial migration. |
| `users.role` values | Historical ENUM definition exists but excludes current accepted roles. Role/permission tables exist separately; authoritative model is unresolved. |
| `users`, `doctor_profiles`, `beds`, clinical and financial parent relations | Historical core FK graph exists, but current adjuncts and identifier types do not consistently match it. |

## Dependency order guidance (not an approved import order)

Once actual current DDL is supplied and conflicts are resolved:

1. Establish identity parents (`users`, `patients`, any retained `admin_accounts`, and confirmed doctor profiles).
2. Add auth/role/session tables and patient login accounts after their confirmed parents.
3. Add appointments, canonical visits, admissions, beds, and confirmed clinical parent structures. Do not add a separate encounters table.
4. Add notes, prescriptions/medication rows, investigations/results, ward modules, and referrals.
5. Add invoices/payments before items, allocations, receipts, refunds, and module billing links.
6. Add CMS, classroom, chat, notification, education, and preference modules after their required parents.
7. Declare only FKs supported by source DDL or a reviewed application lifecycle decision, with matching signedness/width and delete behavior.

Do not disable foreign-key checks to conceal ordering or parent/type errors. Do not apply upgrade, rollback, data-backfill, or seed migrations as a substitute for a reviewed initial schema.
