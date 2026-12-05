import { get, post } from "../lib/apiClient";

export const procedureService = {
  async getCatalogue(search = "") {
    const result = await get<{ items: any[] }>("/procedures/payment.php", { action: "catalogue", search });
    return result.items ?? [];
  },
  async list(params: { search?: string; patientId?: number } = {}) {
    const result = await get<{ items: any[] }>("/procedures/payment.php", {
      action: "list",
      search: params.search,
      patient_id: params.patientId,
      limit: 200,
    });
    return result.items ?? [];
  },
  async getDetail(orderId: number) {
    return get<any>("/procedures/payment.php", { action: "detail", order_id: String(orderId) });
  },
  async createOrder(data: Record<string, unknown>) {
    return post<any>("/procedures/payment.php", { action: "create_order", ...data });
  },
  async ensureInvoice(orderId: number) {
    return post<any>("/procedures/payment.php", { action: "ensure_invoice", order_id: orderId });
  },
  async recordPayment(orderId: number, amount: number, paymentMethod: string, idempotencyKey: string) {
    return post<any>("/procedures/payment.php", {
      action: "record_payment",
      order_id: orderId,
      amount,
      payment_method: paymentMethod,
      idempotency_key: idempotencyKey,
    });
  },
};
