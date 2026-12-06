import { get } from "../lib/apiClient";

export interface PatientDashboardSummary {
  patient: Record<string, unknown> | null;
  current_admission: Record<string, unknown> | null;
  appointments: Array<Record<string, unknown>>;
  latest_vitals: Record<string, unknown> | null;
  prescriptions: Array<Record<string, unknown>>;
  investigations: Array<Record<string, unknown>>;
  procedures: Array<Record<string, unknown>>;
  referrals: Array<Record<string, unknown>>;
  financial: Record<string, unknown> | null;
}

export const patientDashboardService = {
  getSummary(patientId: number): Promise<PatientDashboardSummary> {
    return get<PatientDashboardSummary>("/patient-dashboard/summary.php", {
      patient_id: patientId,
    });
  },
};
