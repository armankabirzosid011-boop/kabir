import { get, post } from "@/lib/apiClient";

export interface PatientIdentityMatch {
	id: number;
	register_number: string | null;
	full_name: string;
	name_bn: string | null;
	date_of_birth: string | null;
	gender: string;
	phone: string | null;
	email: string | null;
	status: string;
	registration_complete: number;
	match_fields: string[];
}

export interface PatientRelationshipSummary {
	patient_id: number;
	appointments: Record<string, unknown>[];
	admissions: Record<string, unknown>[];
	prescriptions: Record<string, unknown>[];
	investigations: Record<string, unknown>[];
	vitals: Record<string, unknown>[];
	payments: Record<string, unknown>[];
}

export const patientIdentityService = {
	match: (payload: { phone?: string; email?: string; registerNumber?: string }) =>
		post<{ matches: PatientIdentityMatch[]; requires_confirmation: boolean }>(
			"/patients/match.php",
			payload,
		),
	summary: (patientId: number) =>
		get<PatientRelationshipSummary>("/patients/summary.php", {
			id: String(patientId),
		}),
};
