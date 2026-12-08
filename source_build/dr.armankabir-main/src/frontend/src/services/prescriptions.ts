/**
 * Prescription Service
 *
 * CRUD operations for prescriptions.
 * All data is persisted in MySQL via the PHP API.
 * CamelCase frontend ↔ camelCase PHP API (with mapper for responses).
 */

import { get, post } from '../lib/apiClient';
import type { Prescription } from '../types';
import { mapListFromApi, mapFromApi, type Mapping, toNumber } from '../lib/mappers';

// ── Prescription API mapping ─────────────────────────────────────────────

const prescriptionMapping: Mapping<Prescription> = {
  id: 'id',
  patientId: 'patient_id',
  visitId: 'visit_id',
  appointmentId: 'appointment_id',
  admissionId: 'admission_id',
  prescriptionDate: 'prescription_date',
  diagnosis: 'diagnosis',
  medications: 'medications',
  notes: 'notes',
  advice: 'advice',
  followUpDate: 'follow_up_date',
  sourceType: 'source_type',
  status: 'status',
  referenceNumber: 'reference_number',
  signedBy: 'signed_by',
  prescribingDoctorId: 'prescribing_doctor_id',
  signingDoctorId: 'signing_doctor_id',
  createdByUserId: 'created_by_user_id',
  signedAt: 'signed_at',
  approvedBy: 'approved_by',
  approvedAt: 'approved_at',
  rejectionFeedback: 'rejection_feedback',
  createdAt: 'created_at',
};

const prescriptionTransforms = {
  id: (v: any) => toNumber(v),
  patientId: (v: any) => toNumber(v),
  visitId: (v: any) => toNumber(v),
  prescribingDoctorId: (v: any) => toNumber(v),
  signingDoctorId: (v: any) => toNumber(v),
  createdByUserId: (v: any) => toNumber(v),
  medications: (v: any) => (Array.isArray(v) ? v.map((med: Record<string, any>) => ({
    ...med,
    drugForm: med.drugForm ?? med.drug_form,
    genericName: med.genericName ?? med.generic_name,
    doseUnit: med.doseUnit ?? med.dose_unit,
    quantity: med.quantity,
    refillCount: med.refillCount ?? med.refill_count,
    timingInstructions: med.timingInstructions ?? med.timing_instructions,
    drugName: med.drugName ?? med.drug_name,
    isControlled: med.isControlled ?? med.is_controlled,
    dispensedAs: med.dispensedAs ?? med.dispensed_as,
    substitutedBrand: med.substitutedBrand ?? med.substituted_brand,
  })) : []),
};

// ── Request DTOs ─────────────────────────────────────────────────────────

export interface CreatePrescriptionData {
  patientId: number;
  visitId?: number | null;
  appointmentId?: number | null;
  admissionId?: number | null;
  prescriptionDate?: string;
  diagnosis?: string | null;
  medications: import('../types').Medication[];
  notes?: string | null;
  advice?: string | null;
  followUpDate?: string | null;
  sourceType?: 'opd' | 'emergency' | 'ward' | 'follow_up';
  status?: 'draft' | 'pending_approval' | 'issued';
  validUntil?: string | null;
}

export interface UpdatePrescriptionData extends Partial<CreatePrescriptionData> {
  id: number;
  patientId: number;
}

export const prescriptionService = {
  /** Load the server-derived clinical context for a saved visit */
  async getVisitContext(visitId: number): Promise<Record<string, any>> {
    return get<Record<string, any>>('/visits/prescription-context.php', {
      visit_id: String(visitId),
    });
  },

  /** Get all prescriptions for a patient */
  async getByPatient(patientId: number): Promise<Prescription[]> {
    const result = await get<Record<string, any>[] | { items: Record<string, any>[] }>(
      '/prescriptions/list.php',
      { patient_id: String(patientId) }
    );
    // API may return array directly or wrapped in { items }
    const items = Array.isArray(result) ? result : (result as any).items ?? [];
    return mapListFromApi<Prescription>(items, prescriptionMapping, prescriptionTransforms);
  },

  /** Get a single prescription by ID */
  async getById(id: number): Promise<Prescription | null> {
    try {
      const result = await get<Record<string, any>>('/prescriptions/get.php', { id: String(id) });
      return mapFromApi<Prescription>(result, prescriptionMapping, prescriptionTransforms);
    } catch {
      return null;
    }
  },

  /** Create a new prescription */
  async create(data: CreatePrescriptionData): Promise<Prescription> {
    // PHP reads camelCase
    const result = await post<Record<string, any>>('/prescriptions/create.php', {
      patientId: data.patientId,
      visitId: data.visitId ?? null,
      appointmentId: data.appointmentId ?? null,
      admissionId: data.admissionId ?? null,
      prescriptionDate: data.prescriptionDate,
      diagnosis: data.diagnosis ?? null,
      medications: data.medications,
      notes: data.notes ?? null,
      advice: data.advice ?? null,
      followUpDate: data.followUpDate ?? null,
      sourceType: data.sourceType ?? 'opd',
      status: data.status,
      validUntil: data.validUntil ?? null,
    });
    // create.php returns { id, message } — fetch full record
    const rxId = result?.id;
    if (rxId) return (await this.getById(rxId))!;
    return result as unknown as Prescription;
  },

  /** Update an existing prescription — PHP reads camelCase */
  async update(data: UpdatePrescriptionData): Promise<void> {
    await post('/prescriptions/update.php', {
      id: data.id,
      patientId: data.patientId,
      visitId: data.visitId,
      prescriptionDate: data.prescriptionDate,
      diagnosis: data.diagnosis,
      medications: data.medications,
      notes: data.notes,
      advice: data.advice,
      followUpDate: data.followUpDate,
      validUntil: data.validUntil,
    });
  },

  /** Cancel a prescription (server creates a history-preserving cancellation) */
  async cancel(id: number, reason: string): Promise<void> {
    await post('/prescriptions/delete.php', { id, reason });
  },

  /** Compatibility wrapper: prescriptions are never hard-deleted. */
  async delete(id: number, _patientId: number, reason = 'Cancelled from the prescription interface'): Promise<void> {
    await this.cancel(id, reason);
  },

  /** Submit, approve, reject, issue, amend or cancel through server-authoritative transitions */
  async   action(id: number, action: 'submit' | 'approve' | 'reject' | 'request_changes' | 'issue' | 'amend' | 'cancel', data: Record<string, unknown> = {}): Promise<any> {
    return post<Record<string, any>>('/prescriptions/action.php', { id, action, ...data });
  },

  async recordAdministration(data: {
    patientId: number;
    prescriptionId: number;
    prescriptionMedicationId: number;
    admissionId?: number;
    visitId?: number;
    scheduledAt?: string;
    administeredAt?: string;
    status?: 'given' | 'missed' | 'refused' | 'held' | 'partially_given';
    doseGiven?: string;
    route?: string;
    notes?: string;
  }): Promise<any> {
    return post('/prescriptions/administration-create.php', data);
  },

  async getAdministrationHistory(patientId: number, prescriptionId?: number): Promise<any[]> {
    const result = await get<any[] | { items: any[] }>('/prescriptions/administration-list.php', {
      patient_id: String(patientId),
      ...(prescriptionId ? { prescription_id: String(prescriptionId) } : {}),
    });
    return Array.isArray(result) ? result : (result as any).items ?? [];
  },

  /** Search prescriptions */
  async search(query: string): Promise<Prescription[]> {
    const result = await get<Record<string, any>[]>('/prescriptions/list.php', { search: query });
    const items = Array.isArray(result) ? result : [];
    return mapListFromApi<Prescription>(items, prescriptionMapping, prescriptionTransforms);
  },
};
