import { useQuery } from "@tanstack/react-query";
import { patientIdentityService, type PatientRelationshipSummary } from "@/services/patientIdentityService";
import { useEmailAuth } from "@/hooks/useEmailAuth";

export function usePatientSummary(patientId: number | bigint | null) {
	const { currentDoctor, isInitializing } = useEmailAuth();
	const normalizedId = patientId === null ? null : Number(patientId);
	return useQuery<PatientRelationshipSummary>({
		queryKey: ["patient-summary", normalizedId],
		queryFn: () => patientIdentityService.summary(normalizedId as number),
		enabled:
			!isInitializing
			&& normalizedId !== null
			&& normalizedId > 0
			&& currentDoctor !== null,
		staleTime: 30_000,
	});
}
