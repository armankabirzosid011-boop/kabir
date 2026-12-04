import { get, post } from "@/lib/apiClient";

export interface CentralAdminAccount {
  id: number;
  username: string;
  display_name: string;
  is_active: boolean;
  last_login_at?: string|null;
  created_at?: string;
}

export interface CentralRole {
  id: number;
  name: string;
  slug: string;
  description?: string;
  is_system: number|boolean;
  assigned_accounts?: number;
}

export interface CentralPermission {
  id: number;
  key_name: string;
  module_name: string;
  description?: string;
}

export const adminManagementService = {
  list: (page=1,search="") => get<{items:CentralAdminAccount[];pagination:{total:number}}>(
    "/admin/users/list.php",{page,limit:24,search}
  ),
  create: (data:{username:string;display_name:string;password:string;role_slug:string}) =>
    post<{id:number;username:string}>("/admin/users/create.php",data),
  status: (id:number,action:"activate"|"suspend"|"deactivate"|"restore",reason="") =>
    post("/admin/users/status.php",{id,action,reason}),
  roles: () => get<{roles:CentralRole[];permissions:CentralPermission[]}>("/admin/roles/list.php"),
  migrate: () => post("/admin/migrate.php",{}),
  audit: (page=1) => get<{items:Array<Record<string,unknown>>;pagination:{total:number}}>(
    "/admin/audit/list.php",{page,limit:24}
  ),
  revokeSessions: (id:number) => post<{revoked:number}>("/admin/users/revoke_sessions.php",{id}),
};
