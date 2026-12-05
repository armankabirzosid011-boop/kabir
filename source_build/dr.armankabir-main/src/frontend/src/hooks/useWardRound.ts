import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { wardRoundService } from "@/services/wardRoundService";
import { useEmailAuth } from "@/hooks/useEmailAuth";

export function useWardRoundPatients() {
	const { currentDoctor, isInitializing } = useEmailAuth();
	return useQuery({
		queryKey: ["ward-round", "patients", currentDoctor?.id ?? null],
		queryFn: wardRoundService.patients,
		enabled: !isInitializing && currentDoctor !== null,
		staleTime: 30_000,
	});
}

export function useWardRoundHistory(patientId: number | null, admissionId?: number) {
	const { currentDoctor, isInitializing } = useEmailAuth();
	return useQuery({
		queryKey: ["ward-round", "history", patientId, admissionId ?? null],
		queryFn: () => wardRoundService.list(patientId as number, admissionId),
		enabled:
			!isInitializing
			&& currentDoctor !== null
			&& patientId !== null
			&& patientId > 0,
		staleTime: 30_000,
	});
}

export function useSaveWardRound() {
	const queryClient = useQueryClient();
	return useMutation({
		mutationFn: wardRoundService.save,
		onSuccess: () => {
			void queryClient.invalidateQueries({ queryKey: ["ward-round"] });
		},
	});
}
