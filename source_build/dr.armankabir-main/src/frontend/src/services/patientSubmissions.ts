import { get, post } from "../lib/apiClient";

export interface PatientSubmissionRecord {
  id: number;
  patient_id: number;
  submission_type: string;
  submission_data: Record<string, unknown>;
  status: string;
  reviewer_note: string | null;
  created_at: string;
  updated_at: string;
  linked_record_type: string | null;
  linked_record_id: number | null;
}

export const patientSubmissionService = {
  list(patientId?: number, status?: string) {
    return get<{ items: PatientSubmissionRecord[] }>("/patients/submissions.php", {
      patient_id: patientId,
      status,
    });
  },
  get(id: number) {
    return get<PatientSubmissionRecord>("/patients/submissions.php", {
      submission_id: id,
    });
  },
  submit(data: {
    patient_id?: number;
    submission_type: string;
    submission_data: Record<string, unknown>;
    title?: string;
    correction_of_id?: number;
  }) {
    return post<{ id: number; status: string }>("/patients/submissions.php", {
      action: "submit",
      ...data,
    });
  },
  update(id: number, submissionData: Record<string, unknown>, title?: string) {
    return post<{ id: number; status: string }>("/patients/submissions.php", {
      action: "update",
      submission_id: id,
      submission_data: submissionData,
      title,
    });
  },
  withdraw(id: number) {
    return post<{ id: number; status: string }>("/patients/submissions.php", {
      action: "withdraw",
      submission_id: id,
    });
  },
  review(id: number, status: "under_review" | "approved" | "rejected" | "clarification_required", note?: string) {
    return post<{ id: number; status: string }>("/patients/submissions.php", {
      action: "review",
      submission_id: id,
      status,
      reviewer_note: note,
    });
  },
};
