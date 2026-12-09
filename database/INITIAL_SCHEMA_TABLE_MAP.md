# Initial schema table map

Generated from `database/initial_schema.sql` for the fresh-install draft. Primary keys and foreign keys reflect the SQL definitions, not proof that every endpoint enforces the same integrity rule. API module associations are source-informed groupings; polymorphic relations and application-level links may not be foreign keys. `doctor_profiles.id` is distinct from `users.id`; see the encounter architecture documents for canonical Visit relationships and unresolved legacy `encounter_id` fields.

The `patient_record_access_*` tables are proposed schema support for patient-authorized cross-doctor access; corresponding API enforcement is not implemented. The schema draft does not seed roles or create default accounts.

| Table | Purpose | Primary key | Declared foreign keys | Related API modules |
|---|---|---|---|---|
| `admin_accounts` | Separate content/admin accounts | `id` | — | api/admin, api/auth |
| `admin_impersonations` | Admin impersonation audit/session records | `id` | — | api/admin, api/auth |
| `admin_permissions` | Content/admin permissions | `id` | — | api/admin, api/auth |
| `admin_roles` | Content/admin roles | `id` | — | api/admin, api/auth |
| `app_navigation_audit` | Navigation configuration audit history | `id` | — | api/navigation |
| `app_navigation_sections` | Application navigation sections | `id` | — | api/navigation |
| `appointment_fee_config` | Appointment fee configuration | `id` | — | api/appointments, api/appointment_central_service.php |
| `appointment_financial_links` | Appointment-to-invoice links | `appointment_id` | — | api/appointments, api/appointment_central_service.php |
| `appointment_number_sequences` | Appointment number generation sequence | `id` | — | api/appointments, api/appointment_central_service.php |
| `appointment_settings` | Appointment booking settings | `id` | — | api/appointments, api/appointment_central_service.php |
| `auth_sessions` | Polymorphic cross-account sessions | `id` | — | api/auth, API authentication middleware |
| `chat_conversations` | Patient/staff conversations | `id` | — | api/chat |
| `chat_participants` | Conversation participants | `id` | — | api/chat |
| `classroom_courses` | Classroom course catalogue | `id` | — | api/classroom |
| `classroom_quizzes` | Classroom quizzes | `id` | — | api/classroom |
| `clinic_gallery_audit_logs` | Clinic gallery audit history | `id` | — | api/clinic-gallery |
| `clinic_gallery_categories` | Clinic gallery categories | `id` | — | api/clinic-gallery |
| `clinical_note_revisions` | Clinical note revision history | `id` | — | api/visits, api/clinical, api/vitals |
| `financial_payment_categories` | Configurable payment categories | `id` | — | api/financial, api/payments |
| `financial_receipts` | Financial receipts | `id` | — | api/financial, api/payments |
| `financial_refunds` | Refund requests and processing | `id` | — | api/financial, api/payments |
| `footer_config` | Footer content and settings | `id` | — | api/footer |
| `footer_opening_hours` | Footer opening hours | `id` | — | api/footer |
| `footer_quick_links` | Footer quick links | `id` | — | api/footer |
| `footer_social_links` | Footer social links | `id` | — | api/footer |
| `hero_section_versions` | Homepage hero content versions | `id` | — | api/frontpage, api/announcements |
| `investigation_catalogue` | Investigation test catalogue | `id` | — | api/investigations |
| `learning_video_advice` | Learning video advice | `id` | — | api/learning-videos |
| `learning_video_articles` | Learning video articles | `id` | — | api/learning-videos |
| `learning_video_instructions` | Learning video instructions | `id` | — | api/learning-videos |
| `learning_video_patient_activity` | Learning video patient activity | `id` | — | api/learning-videos |
| `learning_video_recommendation_instructions` | Learning video recommendation instructions | `id` | — | api/learning-videos |
| `learning_video_recommendations` | Patient video recommendations | `id` | — | api/learning-videos |
| `learning_video_resources` | Learning video resources | `id` | — | api/learning-videos |
| `learning_videos` | Patient education video catalogue | `id` | — | api/learning-videos |
| `password_reset_tokens` | Password recovery tokens (hashed) | `id` | — | api/auth, API authentication middleware |
| `patient_advice_assignments` | Patient-specific advice assignments | `id` | — | api/advice |
| `patient_advice_revisions` | Patient advice revisions | `id` | — | api/advice |
| `patient_advice_templates` | Patient advice templates | `id` | — | api/advice |
| `patient_handover_acknowledgments` | Patient handover acknowledgments | `id` | — | api/patients, api/patient-auth |
| `payment_allocations` | Payment-to-invoice/item allocations | `id` | — | api/financial, api/payments |
| `prescription_events` | Prescription audit/status events | `id` | — | api/prescriptions |
| `procedure_catalogue` | Procedure catalogue | `id` | — | api/procedures |
| `schema_migrations` | Runtime migration ledger | `id` | — | API runtime migration/installers |
| `staff_attendance` | Staff attendance records | `id` | — | api/staff |
| `staff_leave_requests` | Staff leave requests | `id` | — | api/staff |
| `staff_profiles` | Staff employment profiles | `id` | — | api/staff |
| `staff_shifts` | Staff shift assignments | `id` | — | api/staff |
| `testimonial_status_history` | Testimonial status history | `id` | — | api/testimonials |
| `testimonials` | Public testimonials and publication consent | `id` | — | api/testimonials |
| `user_preferences` | Per-owner application preferences | `id` | — | api/settings |
| `users` | Staff/system-user authentication and user identity | `id` | suspended_by → users.id; deactivated_by → users.id | api/auth, API authentication middleware |
| `doctor_profiles` | Doctor public/profile identity, separate from users | `id` | user_id → users.id; suspended_by → users.id | api/doctor-profiles |
| `doctor_cvs` | Doctor CV content | `id` | doctor_profile_id → doctor_profiles.id | api/doctor-cv |
| `investigation_rate_versions` | Investigation catalogue pricing history | `id` | catalogue_id → investigation_catalogue.id; changed_by → users.id | api/investigations |
| `admin_account_roles` | Admin account-to-role assignments | `account_type, account_id, role_id` | role_id → admin_roles.id | api/admin, api/auth |
| `admin_permission_overrides` | Admin permission overrides | `account_type, account_id, permission_id` | permission_id → admin_permissions.id | api/admin, api/auth |
| `admin_role_permissions` | Admin role-to-permission links | `role_id, permission_id` | role_id → admin_roles.id; permission_id → admin_permissions.id | api/admin, api/auth |
| `admin_sessions` | Content/admin sessions | `id` | admin_id → admin_accounts.id | api/admin, api/auth |
| `app_navigation_items` | Application navigation menu items | `id` | section_id → app_navigation_sections.id | api/navigation |
| `classroom_announcements` | Class announcements | `id` | course_id → classroom_courses.id; created_by → users.id | api/classroom |
| `classroom_exam_schedules` | Exam schedules | `id` | created_by → users.id | api/classroom |
| `classroom_modules` | Course modules | `id` | course_id → classroom_courses.id | api/classroom |
| `classroom_quiz_questions` | Quiz questions | `id` | quiz_id → classroom_quizzes.id | api/classroom |
| `classroom_students` | Classroom student accounts | `id` | user_id → users.id | api/classroom |
| `clinic_gallery_images` | Clinic gallery images | `id` | category_id → clinic_gallery_categories.id | api/clinic-gallery |
| `doctor_chambers` | Doctor chamber/clinic locations | `id` | doctor_profile_id → doctor_profiles.id | api/doctor-profiles |
| `doctor_cv_awards` | Doctor cv awards | `id` | doctor_cv_id → doctor_cvs.id | api/doctor-cv |
| `doctor_cv_experience` | Doctor cv experience | `id` | doctor_cv_id → doctor_cvs.id | api/doctor-cv |
| `doctor_cv_memberships` | Doctor cv memberships | `id` | doctor_cv_id → doctor_cvs.id | api/doctor-cv |
| `doctor_cv_publications` | Doctor cv publications | `id` | doctor_cv_id → doctor_cvs.id | api/doctor-cv |
| `doctor_cv_qualifications` | Doctor cv qualifications | `id` | doctor_cv_id → doctor_cvs.id | api/doctor-cv |
| `homepage_announcements` | Homepage announcements | `id` | created_by → users.id; updated_by → users.id | api/frontpage, api/announcements |
| `patients` | Patient master identity | `id` | created_by → users.id; archived_by_user_id → users.id | api/patients, api/patient-auth |
| `family_history_risk` | Structured family-history risk facts | `id` | patient_id → patients.id; recorded_by_user_id → users.id | api/patients/health history |
| `patient_health_submissions` | Patient-submitted health forms | `id` | patient_id → patients.id; submitted_by_user_id → users.id; reviewed_by_user_id → users.id | api/patients, api/patient-auth |
| `patient_medical_history` | Patient-reported/verified history facts | `id` | patient_id → patients.id; recorded_by_user_id → users.id; reviewed_by_user_id → users.id | api/patients, api/patient-auth |
| `patient_referrals` | Patient referral records | `id` | patient_id → patients.id; referring_user_id → users.id; receiving_user_id → users.id | api/patients/referrals.php |
| `patient_referral_documents` | Referral documents | `id` | referral_id → patient_referrals.id; patient_id → patients.id; uploaded_by → users.id | api/patients/referrals.php |
| `patient_referral_events` | Referral status/audit events | `id` | referral_id → patient_referrals.id; actor_user_id → users.id | api/patients/referrals.php |
| `site_settings` | Global site configuration | `id` | updated_by → users.id | api/settings |
| `user_permission_overrides` | System-user permission overrides | `user_id, permission_id` | permission_id → admin_permissions.id | api/auth, API authentication middleware |
| `user_roles` | System-user role assignments | `user_id, role_id` | role_id → admin_roles.id | api/auth, API authentication middleware |
| `user_sessions` | System-user sessions | `id` | user_id → users.id | api/auth, API authentication middleware |
| `admissions` | Inpatient admission records | `id` | patient_id → patients.id; admitting_doctor → users.id; responsible_doctor_profile_id → doctor_profiles.id; created_by → users.id | api/admissions, api/ward-round, api/handover |
| `discharge_summaries` | Inpatient discharge summaries | `id` | admission_id → admissions.id; patient_id → patients.id; created_by → users.id; finalized_by → users.id | api/admissions, api/ward-round, api/handover |
| `patient_handovers` | Inpatient shift handovers | `id` | patient_id → patients.id; admission_id → admissions.id; given_by_user_id → users.id; taken_by_user_id → users.id; acknowledged_by → users.id | api/patients, api/patient-auth |
| `patient_handover_tasks` | Inpatient handover tasks | `id` | handover_id → patient_handovers.id; carried_over_from_id → patient_handover_tasks.id; completed_by → users.id | api/patients, api/patient-auth |
| `ward_rounds` | Inpatient ward-round progress entries | `id` | patient_id → patients.id; admission_id → admissions.id; doctor_id → users.id; responsible_doctor_profile_id → doctor_profiles.id; finalized_by → users.id; created_by → users.id; updated_by → users.id | api/admissions, api/ward-round, api/handover |
| `ward_round_amendments` | Ward-round amendment history | `id` | ward_round_id → ward_rounds.id; amended_by → users.id | api/admissions, api/ward-round, api/handover |
| `appointments` | Appointment bookings and doctor assignment | `id` | patient_id → patients.id; doctor_id → users.id; doctor_profile_id → doctor_profiles.id; chamber_id → doctor_chambers.id; fee_config_id → appointment_fee_config.id; created_by → users.id | api/appointments, api/appointment_central_service.php |
| `appointment_notifications` | Appointment notification delivery log | `id` | appointment_id → appointments.id; patient_id → patients.id | api/appointments, api/appointment_central_service.php |
| `appointment_status_history` | Appointment status transition history | `id` | appointment_id → appointments.id; changed_by → users.id | api/appointments, api/appointment_central_service.php |
| `patient_referral_appointments` | Referral-to-appointment links | `referral_id, appointment_id` | referral_id → patient_referrals.id; appointment_id → appointments.id; created_by → users.id | api/patients/referrals.php |
| `audit_logs` | Application audit events | `id` | user_id → users.id; patient_id → patients.id | api/audit, application audit helpers |
| `beds` | Bed/ward availability | `id` | current_patient_id → patients.id | api/admissions, api/ward-round, api/handover |
| `chat_messages` | Conversation messages | `id` | conversation_id → chat_conversations.id; patient_id → patients.id; sender_id → users.id; sender_user_id → users.id; sender_patient_id → patients.id | api/chat |
| `classroom_enrollments` | Course enrollments | `id` | student_id → classroom_students.id; course_id → classroom_courses.id | api/classroom |
| `classroom_lessons` | Classroom lessons | `id` | course_id → classroom_courses.id; module_id → classroom_modules.id | api/classroom |
| `classroom_quiz_attempts` | Quiz attempts | `id` | student_id → classroom_students.id; quiz_id → classroom_quizzes.id | api/classroom |
| `classroom_quiz_options` | Quiz answer options | `id` | question_id → classroom_quiz_questions.id | api/classroom |
| `doctor_schedule_exceptions` | Doctor schedule exceptions | `id` | doctor_profile_id → doctor_profiles.id; chamber_id → doctor_chambers.id | api/doctor-profiles |
| `doctor_schedules` | Doctor schedules | `id` | doctor_profile_id → doctor_profiles.id; chamber_id → doctor_chambers.id | api/doctor-profiles |
| `invoices` | Patient invoices | `id` | patient_id → patients.id; created_by → users.id | api/financial, api/payments |
| `notifications` | Application notifications | `id` | user_id → users.id; patient_id → patients.id; created_by → users.id | api/notifications |
| `patient_consultants` | Patient-to-consultant assignments | `id` | patient_id → patients.id; consultant_id → users.id; assigned_by → users.id | api/patients, api/patient-auth |
| `patient_login` | Patient portal credentials and account approval | `id` | patient_id → patients.id; approved_by → users.id | api/patients, api/patient-auth |
| `payments` | Payment transactions | `id` | patient_id → patients.id; received_by → users.id | api/financial, api/payments |
| `visits` | Canonical clinical encounter master | `id` | patient_id → patients.id; appointment_id → appointments.id; responsible_doctor_profile_id → doctor_profiles.id; created_by → users.id; deleted_by_user_id → users.id | api/visits, api/clinical, api/vitals |
| `classroom_class_schedules` | Class schedules | `id` | course_id → classroom_courses.id; lesson_id → classroom_lessons.id | api/classroom |
| `classroom_lesson_progress` | Lesson completion tracking | `id` | enrollment_id → classroom_enrollments.id; lesson_id → classroom_lessons.id | api/classroom |
| `classroom_quiz_student_answers` | Student answers | `id` | attempt_id → classroom_quiz_attempts.id; question_id → classroom_quiz_questions.id; selected_option_id → classroom_quiz_options.id | api/classroom |
| `classroom_resources` | Course/lesson resources | `id` | lesson_id → classroom_lessons.id; course_id → classroom_courses.id; uploaded_by → users.id | api/classroom |
| `clinical_notes` | Clinical notes and visit/admission documentation | `id` | patient_id → patients.id; visit_id → visits.id; admission_id → admissions.id; original_note_id → clinical_notes.id; finalized_by → users.id; signed_by → users.id; deleted_by → users.id; created_by → users.id | api/visits, api/clinical, api/vitals |
| `procedure_orders` | Clinical procedure orders | `id` | patient_id → patients.id; procedure_id → procedure_catalogue.id; ordering_provider_id → users.id; performing_provider_id → users.id; appointment_id → appointments.id; admission_id → admissions.id; clinical_note_id → clinical_notes.id; consent_recorded_by → users.id; reviewed_by → users.id; scheduled_by → users.id; performed_clinician_id → users.id; finalized_by → users.id; cancelled_by → users.id; created_by → users.id; updated_by → users.id | api/procedures |
| `procedure_events` | Procedure order audit/status events | `id` | procedure_order_id → procedure_orders.id; actor_user_id → users.id | api/procedures |
| `procedure_documentation` | Procedure findings and documentation | `id` | procedure_order_id → procedure_orders.id; clinical_note_id → clinical_notes.id; original_documentation_id → procedure_documentation.id; performing_clinician_id → users.id; created_by → users.id; finalized_by → users.id | api/procedures |
| `investigations` | Investigation orders and status/results | `id` | test_id → investigation_catalogue.id; patient_id → patients.id; visit_id → visits.id; appointment_id → appointments.id; admission_id → admissions.id; ordered_by → users.id; ordering_doctor_profile_id → doctor_profiles.id; cancelled_by → users.id; invoice_id → invoices.id; result_entered_by → users.id; verified_by → users.id; released_by → users.id | api/investigations |
| `investigation_events` | Investigation order audit/status events | `id` | investigation_id → investigations.id; actor_user_id → users.id | api/investigations |
| `investigation_result_versions` | Investigation result version history | `id` | investigation_id → investigations.id; entered_by → users.id; verified_by → users.id | api/investigations |
| `investigation_samples` | Investigation sample collection records | `id` | investigation_id → investigations.id; collected_by → users.id | api/investigations |
| `invoice_items` | Invoice items | `id` | invoice_id → invoices.id | api/financial, api/payments |
| `investigation_financial_links` | Investigation-to-invoice links | `investigation_id` | investigation_id → investigations.id; invoice_id → invoices.id; invoice_item_id → invoice_items.id; created_by → users.id | api/investigations |
| `procedure_financial_links` | Procedure-to-invoice links | `procedure_order_id` | procedure_order_id → procedure_orders.id; invoice_id → invoices.id; invoice_item_id → invoice_items.id; created_by → users.id | api/procedures |
| `patient_record_access_requests` | Patient-authorized cross-doctor access requests (proposed) | `id` | patient_id → patients.id; requester_doctor_profile_id → doctor_profiles.id; requested_by_user_id → users.id; decided_by_patient_login_id → patient_login.id; visit_id → visits.id | Proposed; no corresponding enforcement API found |
| `patient_sessions` | Patient portal sessions | `id` | patient_login_id → patient_login.id | api/patients, api/patient-auth |
| `payment_invoices` | Payment-to-invoice allocation links | `id` | payment_id → payments.id; invoice_id → invoices.id | api/financial, api/payments |
| `prescriptions` | Medication prescriptions linked to patients and visits | `id` | patient_id → patients.id; visit_id → visits.id; appointment_id → appointments.id; admission_id → admissions.id; draft_owner_user_id → users.id; prescribed_by → users.id; prescribing_doctor_profile_id → doctor_profiles.id; signing_doctor_profile_id → doctor_profiles.id; approved_by → users.id; rejected_by → users.id; signed_by → users.id; cancelled_by → users.id; created_by → users.id; amended_from_id → prescriptions.id; superseded_by_id → prescriptions.id | api/prescriptions |
| `vital_signs` | Structured patient measurements | `id` | patient_id → patients.id; visit_id → visits.id; admission_id → admissions.id; recorded_by → users.id; corrected_by → users.id | api/visits, api/clinical, api/vitals |
| `investigation_results` | Investigation result observations | `id` | investigation_id → investigations.id; recorded_by → users.id; entered_by → users.id; verified_by → users.id; released_by → users.id | api/investigations |
| `patient_record_access_grants` | Scoped patient-authorized cross-doctor access grants (proposed) | `id` | patient_id → patients.id; doctor_profile_id → doctor_profiles.id; approved_request_id → patient_record_access_requests.id; granted_by_patient_login_id → patient_login.id; revoked_by_patient_login_id → patient_login.id; visit_id → visits.id | Proposed; no corresponding enforcement API found |
| `prescription_medications` | Prescription medications | `id` | prescription_id → prescriptions.id | api/prescriptions |
| `medication_administrations` | Medication administration records | `id` | patient_id → patients.id; prescription_id → prescriptions.id; prescription_medication_id → prescription_medications.id; admission_id → admissions.id; visit_id → visits.id; administered_by → users.id | See current module usage; name-based mapping |
| `patient_record_access_audit` | Record-access audit trail (proposed) | `id` | patient_id → patients.id; doctor_profile_id → doctor_profiles.id; actor_user_id → users.id; grant_id → patient_record_access_grants.id; request_id → patient_record_access_requests.id | Proposed; no corresponding enforcement API found |
