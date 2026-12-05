import { get, post } from "../lib/apiClient";

export const otherPaymentService = {
  getCategories: () =>
    get<{ items: any[] }>("/financial/other-payments.php", { action: "categories" }).then((r) => r.items ?? []),
  getHistory: (params: { search?: string; patientId?: number } = {}) =>
    get<{ items: any[] }>("/financial/other-payments.php", {
      action: "history",
      search: params.search,
      patient_id: params.patientId,
      limit: 200,
    }).then((r) => r.items ?? []),
  getAdvance: (patientId: number) =>
    get<any>("/financial/other-payments.php", { action: "advance", patient_id: String(patientId) }),
  record: (data: Record<string, unknown>) =>
    post<any>("/financial/other-payments.php", { action: "record_payment", ...data }),
  receiveAdvance: (data: Record<string, unknown>) =>
    post<any>("/financial/other-payments.php", { action: "receive_advance", ...data }),
};
