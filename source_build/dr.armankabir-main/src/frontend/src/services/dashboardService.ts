import { get } from "@/lib/apiClient";

export interface DashboardCounts {
	authorized_patients: number;
	appointments_today: number;
	admissions_active: number;
	beds_available: number;
	beds_occupied: number;
	pending_prescriptions: number;
	new_investigation_results: number;
	unpaid_payments: number;
}

export interface DashboardSummary {
	role: string;
	role_title: string;
	counts: DashboardCounts;
	timezone: string;
	generated_at: string;
}

export interface DashboardTask {
	key: string;
	type: string;
	label: string;
	route: string;
	patient_id: number;
	status: string;
	created_at: string;
}

export interface DashboardAlert {
	key: string;
	type: string;
	severity: string;
	label: string;
	route: string;
	patient_id: number;
	created_at: string;
}

export interface DashboardActivity {
	key: string;
	action: string;
	entity_type: string;
	entity_id: number | null;
	patient_id: number | null;
	user_name: string | null;
	patient_name: string | null;
	created_at: string;
}

export const dashboardService = {
	summary: () => get<DashboardSummary>("/dashboard/summary.php"),
	tasks: () => get<{ tasks: DashboardTask[] }>("/dashboard/tasks.php"),
	alerts: () => get<{ alerts: DashboardAlert[] }>("/dashboard/alerts.php"),
	activity: () => get<{ activity: DashboardActivity[] }>("/dashboard/activity.php"),
};
