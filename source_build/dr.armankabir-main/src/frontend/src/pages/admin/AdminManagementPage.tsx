import { useEffect, useState } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { toast } from "sonner";
import { adminManagementService, type CentralAdminAccount, type CentralRole } from "@/services/adminManagement";

export default function AdminManagementPage() {
  const [admins,setAdmins]=useState<CentralAdminAccount[]>([]);
  const [roles,setRoles]=useState<CentralRole[]>([]);
  const [search,setSearch]=useState("");
  const [form,setForm]=useState({username:"",display_name:"",password:"",role_slug:"content_admin"});
  const [saving,setSaving]=useState(false);
  const load=async()=>{try{setAdmins((await adminManagementService.list(1,search)).items);const data=await adminManagementService.roles();setRoles(data.roles);}catch(error){toast.error(error instanceof Error?error.message:"Could not load administrators.");}};
  useEffect(()=>{void load();},[]);
  const create=async()=>{if(form.username.length<3||form.password.length<10){toast.error("Enter a valid username and a password of at least 10 characters.");return;}setSaving(true);try{await adminManagementService.create(form);toast.success("Administrator created.");setForm({username:"",display_name:"",password:"",role_slug:"content_admin"});await load();}catch(error){toast.error(error instanceof Error?error.message:"Could not create administrator.");}finally{setSaving(false)}};
  const status=async(account:CentralAdminAccount,action:"activate"|"deactivate")=>{if(action==="deactivate"&&!window.confirm(`Deactivate ${account.username}? Active sessions will be revoked.`))return;try{await adminManagementService.status(account.id,action);toast.success("Administrator status updated.");await load();}catch(error){toast.error(error instanceof Error?error.message:"Could not update administrator.");}};
  return <div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
    <header><p className="text-sm font-medium text-primary">Super Admin</p><h1 className="text-2xl font-bold">Administration and Roles</h1></header>
    <Card><CardHeader><CardTitle>Create Administrator</CardTitle></CardHeader><CardContent className="grid gap-4 sm:grid-cols-2">
      <div><Label>Username</Label><Input value={form.username} onChange={(e)=>setForm({...form,username:e.target.value})}/></div>
      <div><Label>Display name</Label><Input value={form.display_name} onChange={(e)=>setForm({...form,display_name:e.target.value})}/></div>
      <div><Label>Password</Label><Input type="password" value={form.password} onChange={(e)=>setForm({...form,password:e.target.value})}/></div>
      <div><Label>Initial role</Label><select className="h-10 w-full rounded-md border px-3" value={form.role_slug} onChange={(e)=>setForm({...form,role_slug:e.target.value})}><option value="content_admin">Content Admin</option>{roles.filter(r=>r.slug!=="super_admin").map(r=>!r.is_system||r.slug==="system_admin"?<option key={r.slug} value={r.slug}>{r.name}</option>:null)}</select></div>
      <div className="sm:col-span-2 flex justify-end"><Button disabled={saving} onClick={()=>void create()}>{saving?"Creating…":"Create Administrator"}</Button></div>
    </CardContent></Card>
    <Card><CardHeader><CardTitle>Administrators</CardTitle></CardHeader><CardContent className="space-y-4"><Input aria-label="Search administrators" value={search} onChange={(e)=>setSearch(e.target.value)} placeholder="Search username or name"/><Button size="sm" variant="outline" onClick={()=>void load()}>Search</Button><div className="space-y-2">{admins.map(account=><div key={account.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"><div><p className="font-semibold">{account.display_name||account.username}</p><p className="text-xs text-muted-foreground">@{account.username} · {account.is_active?"Active":"Inactive"} · Last login: {account.last_login_at||"Never"}</p></div>    <div className="flex gap-2"><Button size="sm" variant="outline" onClick={()=>{if(window.confirm(`Revoke all sessions for ${account.username}?`))void adminManagementService.revokeSessions(account.id).then(()=>toast.success("Sessions revoked")).catch((error)=>toast.error(error instanceof Error?error.message:"Could not revoke sessions"));}}>Revoke Sessions</Button><Button size="sm" variant={account.is_active?"destructive":"default"} onClick={()=>void status(account,account.is_active?"deactivate":"activate")}>{account.is_active?"Deactivate":"Activate"}</Button></div></div>)}</div></CardContent></Card>
  </div>;
}
