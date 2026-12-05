/**
 * Staff Data Service
 *
 * Persists staff shifts, attendance, and leave requests via the PHP API.
 * All data stored in MySQL via /api/data/ endpoints.
 */

import { get, post } from '../lib/apiClient';

export interface StaffShift {
  id: string;
  staffId: string;
  staffName: string;
  shiftType: 'morning' | 'evening' | 'night';
  startDate: string;
  endDate: string;
  ward: string;
  createdBy: string;
}

export interface AttendanceRecord {
  id: string;
  staffId: string;
  staffName: string;
  date: string;
  loginTime: string;
  logoutTime?: string;
  shiftStatus: 'present' | 'late' | 'absent';
  manualOverride?: boolean;
  overrideNote?: string;
}

export type LeaveType = 'Annual Leave' | 'Sick Leave' | 'Emergency Leave' | 'Training';
export type LeaveStatus = 'pending' | 'approved' | 'rejected';

export interface LeaveRequest {
  id: string;
  staffId: string;
  staffName: string;
  staffRole: string;
  startDate: string;
  endDate: string;
  leaveType: LeaveType;
  reason: string;
  status: LeaveStatus;
  adminNote: string;
  requestedAt: string;
  reviewedAt?: string;
  reviewedBy?: string;
}

const SHIFTS_KEY = 'staff_shifts';
const ATTENDANCE_KEY = 'staff_attendance';
const LEAVE_REQUESTS_KEY = 'leave_requests';

async function loadData<T>(key: string): Promise<T[]> {
  try {
    const result = await get<{ setting_value: T[] }>('/data/get.php', { key });
    return result?.setting_value ?? [];
  } catch {
    return [];
  }
}

async function saveData<T>(key: string, value: T[]): Promise<void> {
  await post('/data/save.php', { key, value });
}

export const staffDataService = {
  // ── Shifts ──────────────────────────────────────────────────────────────────
  async loadShifts(): Promise<StaffShift[]> {
    const rows = await get<{ items: Record<string, any>[] }>('/staff/operations.php', { action: 'shifts' });
    return (rows.items ?? []).map((row) => ({
      id: String(row.id),
      staffId: String(row.staff_user_id),
      staffName: row.staff_name ?? '',
      shiftType: row.shift_type,
      startDate: row.shift_date,
      endDate: row.shift_date,
      ward: row.assigned_location ?? row.department ?? '',
      createdBy: String(row.assigned_by ?? ''),
    }));
  },
  async saveShifts(shifts: StaffShift[]): Promise<void> {
    for (const shift of shifts) {
      await post('/staff/operations.php', {
        action: 'create_shift',
        staff_user_id: Number(shift.staffId),
        shift_date: shift.startDate,
        shift_type: shift.shiftType,
        department: shift.ward,
        assigned_location: shift.ward,
        notes: '',
      });
    }
  },

  // ── Attendance ──────────────────────────────────────────────────────────────
  async loadAttendance(): Promise<AttendanceRecord[]> {
    const rows = await get<{ items: Record<string, any>[] }>('/staff/operations.php', { action: 'attendance' });
    return (rows.items ?? []).map((row) => ({
      id: String(row.id),
      staffId: String(row.staff_user_id),
      staffName: row.staff_name ?? '',
      date: row.attendance_date,
      loginTime: row.check_in_at ? String(row.check_in_at).slice(11, 16) : '',
      logoutTime: row.check_out_at ? String(row.check_out_at).slice(11, 16) : undefined,
      shiftStatus: row.attendance_status,
      manualOverride: Boolean(row.correction_reason),
      overrideNote: row.correction_reason ?? undefined,
    }));
  },
  async saveAttendance(records: AttendanceRecord[]): Promise<void> {
    for (const record of records) {
      await post('/staff/operations.php', {
        action: 'record_attendance',
        staff_user_id: Number(record.staffId),
        attendance_date: record.date,
        check_in_at: record.loginTime ? `${record.date} ${record.loginTime}:00` : null,
        check_out_at: record.logoutTime ? `${record.date} ${record.logoutTime}:00` : null,
        attendance_status: record.shiftStatus,
        correction: record.manualOverride ? record.overrideNote || 'Attendance corrected' : undefined,
      });
    }
  },

  // ── Leave Requests ──────────────────────────────────────────────────────────
  async loadLeaveRequests(): Promise<LeaveRequest[]> {
    const rows = await get<{ items: Record<string, any>[] }>('/staff/operations.php', { action: 'leave' });
    return (rows.items ?? []).map((row) => ({
      id: String(row.id),
      staffId: String(row.staff_user_id),
      staffName: row.staff_name ?? '',
      staffRole: row.staff_role ?? '',
      startDate: row.start_date,
      endDate: row.end_date,
      leaveType: row.leave_type,
      reason: row.reason ?? '',
      status: row.approval_status,
      adminNote: row.rejection_reason ?? '',
      requestedAt: row.requested_at,
      reviewedAt: row.approval_date ?? undefined,
      reviewedBy: row.approved_by ? String(row.approved_by) : undefined,
    }));
  },
  async saveLeaveRequests(requests: LeaveRequest[]): Promise<void> {
    for (const request of requests) {
      if (request.status === 'pending') {
        await post('/staff/operations.php', {
          action: 'request_leave',
          staff_user_id: Number(request.staffId),
          leave_type: request.leaveType,
          start_date: request.startDate,
          end_date: request.endDate,
          reason: request.reason,
        });
      } else {
        await post('/staff/operations.php', {
          action: 'review_leave',
          leave_id: Number(request.id),
          approval_status: request.status,
          rejection_reason: request.adminNote,
        });
      }
    }
  },
};
