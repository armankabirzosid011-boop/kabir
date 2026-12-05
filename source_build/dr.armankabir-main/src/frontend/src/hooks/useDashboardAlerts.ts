import { useQuery } from "@tanstack/react-query";
import { dashboardService, type DashboardAlert } from "@/services/dashboardService";
import { useEmailAuth } from "@/hooks/useEmailAuth";

export function useDashboardAlerts() {
	const { currentDoctor, isInitializing } = useEmailAuth();
	return useQuery<{ alerts: DashboardAlert[] }>({
		queryKey: ["dashboard", "alerts", currentDoctor?.id ?? null],
		queryFn: dashboardService.alerts,
		enabled: !isInitializing && currentDoctor !== null,
		staleTime: 30_000,
	});
}
