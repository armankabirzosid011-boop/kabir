# Initial schema validation report

## Scope and result

- Draft: `database/initial_schema.sql` for a new, empty MariaDB 10.11 database.
- Tables: **134**, each defined once.
- SQL execution against MariaDB/MySQL: **NOT RUN**. No local server/client was available; no cPanel or hosted database was accessed.
- Validation performed: static DDL/table/FK/type/order/safety checks using repository-local parsing. These checks do not replace a disposable MariaDB import test.
- Readiness: **draft for manual review; not ready for production import** until blockers and decisions below are resolved and a real disposable MariaDB import is validated.
- The file contains DDL only, no patient/user/application records, credentials, or tokens, and no `DROP`, `TRUNCATE`, `INSERT`, or data-update statements. It does not create/select the target database; select the new database before import.

## Static validation results

- Unique table definitions: PASS (134/134).
- Foreign-key targets: PASS; all 244 declared foreign keys resolve to included parent tables and columns.
- Foreign-key data types and signedness: PASS; local static comparison found no type mismatch.
- Dependency order: PASS; every parent table precedes its child; no FK dependency cycles.
- Duplicate named constraints: PASS; none detected.
- Destructive or data-bearing statements in the schema: PASS; none detected.
- Encounter identifiers: four `encounter_id` columns remain `INT UNSIGNED` with no `visits` foreign key; namespaces remain unresolved.

## Table creation order

```text
admin_accounts, admin_impersonations, admin_permissions, admin_roles
app_navigation_audit, app_navigation_sections, appointment_fee_config, appointment_financial_links
appointment_number_sequences, appointment_settings, auth_sessions, chat_conversations
chat_participants, classroom_courses, classroom_quizzes, clinic_gallery_audit_logs
clinic_gallery_categories, clinical_note_revisions, financial_payment_categories, financial_receipts
financial_refunds, footer_config, footer_opening_hours, footer_quick_links
footer_social_links, hero_section_versions, investigation_catalogue, learning_video_advice
learning_video_articles, learning_video_instructions, learning_video_patient_activity, learning_video_recommendation_instructions
learning_video_recommendations, learning_video_resources, learning_videos, password_reset_tokens
patient_advice_assignments, patient_advice_revisions, patient_advice_templates, patient_handover_acknowledgments
payment_allocations, prescription_events, procedure_catalogue, schema_migrations
staff_attendance, staff_leave_requests, staff_profiles, staff_shifts
testimonial_status_history, testimonials, user_preferences, users
admin_sessions, user_permission_overrides, admin_permission_overrides, admin_role_permissions
admin_account_roles, user_roles, app_navigation_items, classroom_modules
classroom_quiz_questions, clinic_gallery_images, classroom_announcements, patients
classroom_exam_schedules, classroom_students, user_sessions, homepage_announcements
investigation_rate_versions, site_settings, doctor_profiles, classroom_lessons
classroom_quiz_options, patient_health_submissions, invoices, patient_medical_history
family_history_risk, audit_logs, patient_consultants, chat_messages
patient_referrals, notifications, beds, patient_login
classroom_enrollments, classroom_quiz_attempts, admissions, doctor_chambers
payments, doctor_cvs, classroom_resources, classroom_class_schedules
invoice_items, patient_referral_events, patient_referral_documents, patient_sessions
classroom_lesson_progress, classroom_quiz_student_answers, patient_handovers, ward_rounds
discharge_summaries, appointments, doctor_schedules, doctor_schedule_exceptions
payment_invoices, doctor_cv_memberships, doctor_cv_experience, doctor_cv_qualifications
doctor_cv_awards, doctor_cv_publications, patient_handover_tasks, ward_round_amendments
appointment_notifications, appointment_status_history, patient_referral_appointments, visits
vital_signs, patient_record_access_requests, clinical_notes, prescriptions
investigations, patient_record_access_grants, procedure_orders, prescription_medications
investigation_financial_links, investigation_events, investigation_result_versions, investigation_results
investigation_samples, patient_record_access_audit, procedure_events, procedure_documentation
procedure_financial_links, medication_administrations
```

## Migration reconciliation

Repository application SQL files were inspected and definitions consolidated rather than concatenated. DDL from active core/API module definitions and applicable runtime migration/installers is represented. Data backfills, seed inserts, and update statements are not copied. Rollbacks are not initial-install sources. Bundled phpMyAdmin SQL is third-party tooling and is not application schema.

Core patient, appointment, Visit, clinical-note, vital, prescription,
investigation, inpatient, procedure, finance, authentication/RBAC, and content
workflows were reviewed for schema compatibility. An exhaustive machine-
verified mapping of every SQL statement in every PHP endpoint and every React
caller was **not** completed; the specific verified incompatibilities below
must be resolved and API integration tests remain required.

### Application SQL sources reviewed (DDL only; data statements excluded)

- `public_html/api/admin/001_central_admin.sql`
- `public_html/api/admissions/discharge-summary-migration.sql`
- `public_html/api/advice/migration.sql`
- `public_html/api/announcements/schema.sql`
- `public_html/api/appointments/011_central_appointment_system.sql`
- `public_html/api/appointments/012_appointment_scheduling.sql`
- `public_html/api/appointments/payment-migration.sql`
- `public_html/api/audit/migration.sql`
- `public_html/api/auth/001_staff_lifecycle.sql`
- `public_html/api/auth/002_central_rbac.sql`
- `public_html/api/auth/002_password_recovery.sql`
- `public_html/api/auth/003_central_sessions.sql`
- `public_html/api/chat/migration.sql`
- `public_html/api/clinic-gallery/001_create_clinic_gallery.sql`
- `public_html/api/clinical/daily-progress-migration.sql`
- `public_html/api/doctor-cv/schema.sql`
- `public_html/api/doctor-profiles/001_create_doctor_profiles.sql`
- `public_html/api/doctor-profiles/002_chambers.sql`
- `public_html/api/doctor-profiles/003_central_doctor_identity.sql`
- `public_html/api/doctor-profiles/004_central_clinical_doctor_identity.sql`
- `public_html/api/doctor-profiles/005_clinical_attribution.sql`
- `public_html/api/financial/migration.sql`
- `public_html/api/financial/other-migration.sql`
- `public_html/api/financial/reporting-migration.sql`
- `public_html/api/footer/schema.sql`
- `public_html/api/frontpage/hero_versions.sql`
- `public_html/api/handover/migration.sql`
- `public_html/api/investigations/migration.sql`
- `public_html/api/learning-videos/migration.sql`
- `public_html/api/navigation/001_create_navigation.sql`
- `public_html/api/patients/history-migration.sql`
- `public_html/api/patients/overview-migration.sql`
- `public_html/api/patients/submissions-migration.sql`
- `public_html/api/prescriptions/migration.sql`
- `public_html/api/procedures/migration.sql`
- `public_html/api/staff/staff-migration.sql`
- `public_html/api/testimonials/001_create_testimonials.sql`
- `public_html/api/visits/history-centralization-migration.sql`
- `public_html/api/vitals/migration.sql`
- `public_html/api/ward-round/001_ward_round.sql`

### Reconciliation/backfill SQL reviewed but not executed or imported

- `public_html/api/appointments/012_appointment_scheduling.reconciliation.sql`
- `public_html/api/doctor-profiles/003_central_doctor_identity.reconciliation.sql`
- `public_html/api/doctor-profiles/004_central_clinical_doctor_identity.reconciliation.sql`
- `public_html/api/doctor-profiles/005_clinical_attribution.reconciliation.sql`

### Rollback-only SQL reviewed but excluded

- `public_html/api/appointments/012_appointment_scheduling.rollback.sql`
- `public_html/api/appointments/payment-rollback.sql`
- `public_html/api/audit/rollback.sql`
- `public_html/api/doctor-profiles/003_central_doctor_identity.rollback.sql`
- `public_html/api/doctor-profiles/004_central_clinical_doctor_identity.rollback.sql`
- `public_html/api/doctor-profiles/005_clinical_attribution.rollback.sql`
- `public_html/api/financial/other-rollback.sql`
- `public_html/api/financial/rollback.sql`
- `public_html/api/investigations/rollback.sql`
- `public_html/api/prescriptions/rollback.sql`
- `public_html/api/procedures/rollback.sql`
- `public_html/api/settings/rollback.sql`
- `public_html/api/staff/staff-rollback.sql`

Historical core DDL/column inventory was reconciled from repository history at commit `11a730859d043e7b2c21b247e367f0b83cd2a6e2` and existing schema audit documents; a complete old schema export is not present as a current standalone SQL file. This draft cannot confirm what is currently installed on cPanel.

## Major reconciliation choices

- `visits` is the only clinical encounter master; there is no `encounters` table. `appointments` are optional parents of Visits and `visits.appointment_id` is deliberately non-unique.
- The DDL distinguishes `users.id` (system/staff identity) from `doctor_profiles.id` (clinical/public doctor identity). `appointments.doctor_id` and `doctor_profile_id` are separate; the latter is required in this draft.
- Patient registration number remains unique; `patients.phone` is not globally unique. `patient_login.phone` is unique for portal credentials.
- Verified identity references are widened to match `BIGINT UNSIGNED` parent IDs. Unverified `encounter_id` values remain `INT UNSIGNED` with no Visit FK.
- Clinical records use restrictive/nullable references rather than cascading deletion. Visit soft-delete metadata is present, but application enforcement and authorization are not part of this DDL.
- Legacy inline `visits.vital_signs` JSON remains readable; structured `vital_signs` is intended for new observations. No data migration or dual-write behavior is included.
- Three record-sharing tables are newly proposed for patient-scoped access requests/grants/audit. No matching access-control APIs are implemented; the tables alone do not authorize any access.
- No default administrator, patient, doctor, staff, role, or permission data is inserted. Authentication/RBAC tables will be empty unless separately initialized.
- The schema includes only verified `admissions.responsible_doctor_profile_id` attribution. Migration `004_central_clinical_doctor_identity.sql` attempts to index `admissions.doctor_profile_id` without adding that column; historical DDL and current admission endpoints do not verify it as a separate relationship, so the presumed field was not invented.

## Important unresolved API/schema compatibility risks

1. Some public appointment callers can create patientless booking requests, while this schema requires `appointments.patient_id`. A request/registration/linking flow or coordinated caller change is required before deployment.
2. Visit creation currently permits `responsible_doctor_profile_id` to be absent although the desired workflow says every Visit records the treating doctor. Decide whether to require a doctor profile after callers are updated or retain a temporary nullable compatibility period.
3. `visits/create.php` does not accept or persist `appointment_id`; the current booking-to-Visit path therefore cannot reliably link a consultation to its appointment. Add coordinated API/frontend validation of patient and doctor identity and decide how duplicate Visit creation is prevented. The schema intentionally does not enforce one Visit per appointment.
4. The current Visit writer saves submitted vitals to `visits.vital_signs` JSON. It does not write new measurements to structured `vital_signs`. The approved source-of-truth choice requires an API/frontend compatibility change before the structured table can be considered authoritative for new observations.
5. Current application workflows hard-delete Visits in some paths. The draft includes soft-delete metadata only; it does not prevent hard deletes or implement restore, reason validation, permission checks, or audit requirements.
6. Patient-authorized record sharing is schema-only and not enforced. Do not populate/use grant rows until API authorization, scopes, expiry/revocation, patient consent, and access logging are implemented and tested.
7. Current result writers do not calculate `investigation_results.is_abnormal`; the draft supplies the field with default 0 so readers remain compatible, but abnormal-result alerts will not be reliable until calculation rules are defined and implemented.
8. Existing `encounter_id` columns in investigations, referrals, procedure orders, and patient history are retained as unresolved compatibility fields. No namespace conversion or FK is safe without verifying producers and any legacy values.
9. Some fresh-install role/permission records may be required for a usable login, but no seed file or secure first-admin bootstrap is included.
10. The appointment/profile and clinical attribution columns represent the intended central identity model; optional callers and historical migration widths require coordinated API review.
11. `004_central_clinical_doctor_identity.sql` is not safe to run as-is on the historical base because it indexes `admissions.doctor_profile_id` without ensuring the column exists. The consolidated schema does not silently add this second, potentially duplicate admission-doctor identity field.

## MariaDB 10.11 compatibility review

The draft uses InnoDB, `utf8mb4`, ordinary indexes/FKs, `DATETIME`/`TIMESTAMP`, nullable/default expressions, `JSON` columns (MariaDB JSON alias), generated stored columns, and `CHECK` constraints expected to be supported by MariaDB 10.11. This is a static compatibility review only; server parsing and actual FK behavior were not executed.

## Required validation before import

1. Resolve the open choices in `SCHEMA_DECISIONS_REQUIRED.md`, including the unresolved admissions doctor-profile field assumption in migration 004.
2. Coordinate required PHP/API changes; resolve patientless booking, appointment-to-Visit association, treating-doctor requirements, and structured vital-sign writes.
3. Define abnormal-result calculation and role/permission initialization without sample accounts or hardcoded credentials.
4. Obtain an old schema-only export if compatibility with the deployed schema is required; do not copy data.
5. Import this file into a disposable local MariaDB 10.11 database and exercise table creation, constraints, generated columns, and representative prepared statements.
6. Run targeted API integration tests against that disposable database for patient registration, appointment/Visit linkage and duplicate prevention, structured vitals and legacy JSON reads, clinical records, finance, deletion authorization, and patient-sharing permissions.
7. Only then approve manual import to the new cPanel database. No hosted database operation has been performed.
