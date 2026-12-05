/**
 * Audit Service
 *
 * Operations for the audit log.
 * All data is persisted in MySQL via the PHP API.
 */

import { get } from '../lib/apiClient';

export interface AuditLogEntry {
  id: number;
  timestamp: string;
  userRole: string;
  userName: string;
  action: string;
  target: string;
  details?: string;
  module?: string;
  entity_type?: string;
  entity_id?: number | null;
  patient_id?: number | null;
  result?: string;
  created_at?: string;
  user_name?: string;
  old_values?: string | null;
  new_values?: string | null;
}

export const auditService = {
  /** Get all audit log entries */
  async getAll(params?: {
    limit?: number;
    offset?: number;
    userId?: number;
    search?: string;
    module?: string;
    from?: string;
    to?: string;
  }): Promise<AuditLogEntry[]> {
    const limit = params?.limit ?? 50;
    const offset = params?.offset ?? 0;
    const result = await get<{ items: AuditLogEntry[] }>('/audit/list.php', {
      limit,
      page: Math.floor(offset / limit) + 1,
      search: params?.search,
      module: params?.module,
      user_id: params?.userId,
      from: params?.from,
      to: params?.to,
    });
    return result.items ?? [];
  },

  /** Get audit entries for a specific user */
  async getByUser(userId: number): Promise<AuditLogEntry[]> {
    const result = await get<{ items: AuditLogEntry[] }>('/audit/list.php', { user_id: userId });
    return result.items ?? [];
  },

  /** Get audit entries for a specific action type */
  async getByAction(action: string): Promise<AuditLogEntry[]> {
    const result = await get<{ items: AuditLogEntry[] }>('/audit/list.php', { action });
    return result.items ?? [];
  },

  /** Search audit log */
  async search(query: string): Promise<AuditLogEntry[]> {
    const result = await get<{ items: AuditLogEntry[] }>('/audit/list.php', { search: query });
    return result.items ?? [];
  },
  async getDetails(id: number): Promise<AuditLogEntry | null> {
    try {
      return await get<AuditLogEntry>('/audit/details.php', { id: String(id) });
    } catch {
      return null;
    }
  },
};
