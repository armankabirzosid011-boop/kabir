import { get, post } from "@/lib/apiClient";
import type { CanonicalDoctorIdentity } from "@/types/doctorIdentity";

export interface WardRoundPatient {
	admission_id: number;
	patient_id: number;
	admission_date: string;
	ward: string | null;
	bed_number: string | null;
	department: string | null;
	admitting_doctor: number | null;
	admitting_doctor_name: string | null;
	full_name: string;
	name_bn: string | null;
	date_of_birth: string | null;
	gender: string;
	register_number: string | null;
	blood_group: string | null;
	allergies: unknown[];
	chronic_conditions: unknown[];
	latest_round_at: string | null;
}

export interface WardRoundRecord extends CanonicalDoctorIdentity {
	id: number;
	responsibleDoctorId?: number | null;
	createdByUserId?: number | null;
	updatedByUserId?: number | null;
	finalizedByUserId?: number | null;
	patient_id: number;
	admission_id: number | null;
	doctor_id: number;
	round_at: string;
	status: "draft" | "finalized";
	[key: string]: unknown;
}

export const wardRoundService = {
	patients: () =>
		get<{ patients: WardRoundPatient[] }>("/ward-round/patients.php"),
	list: (patientId: number, admissionId?: number) =>
		get<{ rounds: WardRoundRecord[] }>("/ward-round/list.php", {
			patient_id: patientId,
			admission_id: admissionId,
		}),
	save: (payload: Record<string, unknown>) =>
		post<{ id: number; status: "draft" | "finalized" }>("/ward-round/save.php", payload),
	amend: (payload: Record<string, unknown>) =>
		post<{ id: number }>("/ward-round/amend.php", payload),
};
