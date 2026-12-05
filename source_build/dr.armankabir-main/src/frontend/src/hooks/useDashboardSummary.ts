import { useQuery } from "@tanstack/react-query";
import { dashboardService, type DashboardSummary } from "@/services/dashboardService";
import { useEmailAuth } from "@/hooks/useEmailAuth";

export function useDashboardSummary() {
	const { currentDoctor, isInitializing } = useEmailAuth();
	return useQuery<DashboardSummary>({
		queryKey: ["dashboard", "summary", currentDoctor?.id ?? null],
		queryFn: dashboardService.summary,
		enabled: !isInitializing && currentDoctor !== null,
		staleTime: 30_000,
		refetchOnWindowFocus: true,
	});
}
