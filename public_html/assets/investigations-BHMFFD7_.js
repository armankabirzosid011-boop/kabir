import { a8 as get, ad as post, as as del } from "./index-DsV92DCB.js";
const investigationService = {
  /** Get all investigations for a patient */
  async getByPatient(patientId) {
    const result = await get("/investigations/list.php", { patient_id: patientId });
    return result.items ?? [];
  },
  /** Get a single investigation by ID */
  async getById(id) {
    try {
      return await get("/investigations/get.php", { id: String(id) });
    } catch {
      return null;
    }
  },
  /** Create a new investigation order */
  async create(data) {
    return post("/investigations/create.php", {
      patient_id: data.patientId,
      test_id: data.testId,
      test_name: data.testName,
      test_category: data.testCategory,
      ordered_by: data.orderedBy,
      ordered_date: data.orderedDate,
      notes: data.notes,
      appointment_id: data.appointmentId,
      admission_id: data.admissionId,
      encounter_id: data.encounterId,
      source_type: data.sourceType ?? "opd",
      priority: data.priority ?? "routine",
      price_snapshot: data.priceSnapshot,
      idempotency_key: data.idempotencyKey
    });
  },
  /** Update investigation results */
  async updateResult(id, result, resultDate) {
    return post("/investigations/update-result.php", {
      id,
      result,
      result_date: resultDate
    });
  },
  /** Update investigation status */
  async updateStatus(id, status) {
    await post("/investigations/update-status.php", { id, status });
  },
  /** Delete an investigation */
  async delete(id) {
    await del("/investigations/delete.php", { id });
  },
  async getCatalogue() {
    const result = await get("/investigations/catalog.php");
    return result.items ?? [];
  },
  async action(id, action, data = {}) {
    return post("/investigations/action.php", { id, action, ...data });
  },
  /** Search investigations */
  async search(query) {
    const result = await get("/investigations/list.php", { search: query });
    return result.items ?? [];
  }
};
export {
  investigationService as i
};
