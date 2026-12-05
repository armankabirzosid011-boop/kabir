import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useEffect } from "react";
import { useEmailAuth } from "@/hooks/useEmailAuth";
import { navigationService, type NavigationMenu } from "@/services/navigation";

export function useNavigation() {
	const { currentDoctor, isInitializing } = useEmailAuth();
	const queryClient = useQueryClient();
	const accountId = currentDoctor?.id ?? null;

	useEffect(() => {
		if (!accountId) {
			queryClient.removeQueries({ queryKey: ["navigation"] });
		}
	}, [accountId, queryClient]);

	return useQuery<NavigationMenu>({
		queryKey: ["navigation", "my-menu", accountId],
		queryFn: navigationService.myMenu,
		enabled: !isInitializing && accountId !== null,
		staleTime: 30_000,
		retry: 2,
	});
}
