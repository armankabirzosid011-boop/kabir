/**
 * Investigation Service
 *
 * CRUD operations for investigations and lab tests.
 * All data is persisted in MySQL via the PHP API.
 */

import { get, post, del } from '../lib/apiClient';
import type { CanonicalDoctorIdentity } from '../types/doctorIdentity';

export interface InvestigationData extends CanonicalDoctorIdentity {
  id?: number;
  orderingDoctorId?: number | null;
  orderedByUserId?: number | null;
  resultEnteredByUserId?: number | null;
  verifiedByUserId?: number | null;
  releasedByUserId?: number | null;
  patientId: number;
  testName: string;
  testCategory?: string;
  orderedBy?: string;
  orderedDate?: string;
  result?: string;
  resultDate?: string;
  status?: string;
  notes?: string;
  fileUrl?: string;
  testId?: number;
  appointmentId?: number;
  admissionId?: number;
  encounterId?: number;
  sourceType?: 'opd' | 'emergency' | 'ward' | 'walk_in' | 'follow_up';
  priority?: 'routine' | 'urgent' | 'stat';
  priceSnapshot?: number;
  idempotencyKey?: string;
}

export interface InvestigationCatalogueEntry {
  id: number;
  test_name: string;
  test_category?: string | null;
  description?: string | null;
  preparation_instructions?: string | null;
  sample_type?: string | null;
  turnaround_hours?: number | null;
  price_snapshot: number;
  is_active: number;
}

export const investigationService = {
  async getBillingByPatient(patientId: number): Promise<any[]> {
    const result = await get<{ items: any[] }>('/investigations/billing-list.php', { patient_id: patientId });
    return result.items ?? [];
  },
  async getBillingDetails(investigationId: number): Promise<any> {
    return get<any>('/investigations/billing-details.php', { investigation_id: String(investigationId) });
  },
  async createInvoice(data: {
    patientId: number;
    investigationIds: number[];
    discount?: number;
    tax?: number;
    idempotencyKey?: string;
  }): Promise<any> {
    return post<any>('/investigations/create-invoice.php', {
      patient_id: data.patientId,
      investigation_ids: data.investigationIds,
      discount: data.discount ?? 0,
      tax: data.tax ?? 0,
      idempotency_key: data.idempotencyKey,
    });
  },
  async collectPayment(data: {
    invoiceId: number;
    patientId: number;
    amount: number;
    paymentMethod: 'cash' | 'bank_transfer' | 'card' | 'bkash' | 'nagad' | 'other';
    transactionReference?: string;
    idempotencyKey?: string;
  }): Promise<any> {
    return post<any>('/investigations/collect.php', {
      invoice_id: data.invoiceId,
      patient_id: data.patientId,
      amount: data.amount,
      payment_method: data.paymentMethod,
      transaction_reference: data.transactionReference,
      idempotency_key: data.idempotencyKey,
    });
  },
  /** Get all investigations for a patient */
  async getByPatient(patientId: number): Promise<any[]> {
    const result = await get<{ items: any[] }>('/investigations/list.php', { patient_id: patientId });
    return result.items ?? [];
  },

  /** Get a single investigation by ID */
  async getById(id: number): Promise<any | null> {
    try {
      return await get<any>('/investigations/get.php', { id: String(id) });
    } catch {
      return null;
    }
  },

  /** Create a new investigation order */
  async create(data: InvestigationData): Promise<any> {
    return post<any>('/investigations/create.php', {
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
      source_type: data.sourceType ?? 'opd',
      priority: data.priority ?? 'routine',
      price_snapshot: data.priceSnapshot,
      idempotency_key: data.idempotencyKey,
    });
  },

  /** Update investigation results */
  async updateResult(id: number, result: string, resultDate?: string): Promise<any> {
    return post<any>('/investigations/update-result.php', {
      id,
      result,
      result_date: resultDate,
    });
  },

  /** Update investigation status */
  async updateStatus(id: number, status: string): Promise<void> {
    await post('/investigations/update-status.php', { id, status });
  },

  /** Delete an investigation */
  async delete(id: number): Promise<void> {
    await del('/investigations/delete.php', { id });
  },

  async getCatalogue(): Promise<InvestigationCatalogueEntry[]> {
    const result = await get<{ items: InvestigationCatalogueEntry[] }>('/investigations/catalog.php');
    return result.items ?? [];
  },

  async action(id: number, action: 'collect_sample' | 'reject_sample' | 'verify' | 'release' | 'cancel', data: Record<string, unknown> = {}): Promise<any> {
    return post<any>('/investigations/action.php', { id, action, ...data });
  },

  /** Search investigations */
  async search(query: string): Promise<any[]> {
    const result = await get<{ items: any[] }>('/investigations/list.php', { search: query });
    return result.items ?? [];
  },
};
