import { useQuery } from "@tanstack/react-query";
import { dashboardService, type DashboardTask } from "@/services/dashboardService";
import { useEmailAuth } from "@/hooks/useEmailAuth";

export function useDashboardTasks() {
	const { currentDoctor, isInitializing } = useEmailAuth();
	return useQuery<{ tasks: DashboardTask[] }>({
		queryKey: ["dashboard", "tasks", currentDoctor?.id ?? null],
		queryFn: dashboardService.tasks,
		enabled: !isInitializing && currentDoctor !== null,
		staleTime: 30_000,
	});
}
