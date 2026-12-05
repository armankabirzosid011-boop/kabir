import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Download, Lock, RefreshCw, Search, ShieldCheck, X } from "lucide-react";
import { useEffect, useState } from "react";
import { toast } from "sonner";
import { auditService, type AuditLogEntry } from "../services/audit";

export default function AuditLog() {
  const [items, setItems] = useState<AuditLogEntry[]>([]);
  const [loading, setLoading] = useState(true);
  const [forbidden, setForbidden] = useState(false);
  const [search, setSearch] = useState("");
  const [module, setModule] = useState("all");
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [page, setPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);
  const [detail, setDetail] = useState<AuditLogEntry | null>(null);

  async function load() {
    setLoading(true);
    setForbidden(false);
    try {
      const result = await auditService.getAll({
        limit: 50,
        offset: (page - 1) * 50,
        search,
        module: module === "all" ? undefined : module,
        from,
        to,
      } as any);
      setItems(result);
      setTotalPages(Math.max(1, Math.ceil(result.length / 50)));
    } catch (error: any) {
      if (error?.statusCode === 403) setForbidden(true);
      else toast.error(error instanceof Error ? error.message : "Unable to load audit log");
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => { load(); }, [page]);

  async function openDetail(id: number) {
    const event = await auditService.getDetails(id);
    if (!event) toast.error("Unable to load audit event detail");
    else setDetail(event);
  }

  function exportCsv() {
    const header = ["Timestamp","User","Role","Module","Action","Target","Result"];
    const rows = items.map((item) => [
      item.created_at ?? item.timestamp,
      item.user_name ?? item.userName,
      item.userRole,
      item.module ?? item.entity_type,
      item.action,
      item.entity_id ?? "",
      item.result ?? "success",
    ]);
    const csv = [header, ...rows].map((row) =>
      row.map((value) => `"${String(value ?? "").replace(/"/g, '""')}"`).join(",")
    ).join("\n");
    const url = URL.createObjectURL(new Blob([csv], { type: "text/csv" }));
    const link = document.createElement("a");
    link.href = url;
    link.download = `audit-log-${from || "all"}-to-${to || "all"}.csv`;
    link.click();
    URL.revokeObjectURL(url);
  }

  if (forbidden) {
    return (
      <div className="mx-auto mt-16 max-w-xl rounded-2xl border bg-card p-8 text-center">
        <Lock className="mx-auto mb-3 h-10 w-10 text-amber-600" />
        <h1 className="text-lg font-bold">Audit Log access denied</h1>
        <p className="mt-2 text-sm text-muted-foreground">Your role does not include audit-view permission.</p>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-background px-4 py-6 md:px-6">
      <div className="mx-auto max-w-7xl space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <p className="text-xs font-medium text-amber-700">Security</p>
            <h1 className="flex items-center gap-2 text-2xl font-bold"><ShieldCheck className="h-6 w-6" /> Audit Log</h1>
          </div>
          <div className="flex gap-2">
            <Button variant="outline" onClick={load}><RefreshCw className="mr-1.5 h-4 w-4" /> Refresh</Button>
            <Button variant="outline" onClick={exportCsv} disabled={items.length === 0}><Download className="mr-1.5 h-4 w-4" /> CSV</Button>
          </div>
        </div>

        <div className="flex flex-wrap items-end gap-2 rounded-xl border bg-card p-3">
          <div className="relative min-w-48 flex-1">
            <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input className="pl-9" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Actor, action, module or entity" />
          </div>
          <Select value={module} onValueChange={setModule}>
            <SelectTrigger className="w-40"><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All modules</SelectItem>
              {["patients","appointments","prescriptions","investigations","procedures","financial","staff","auth","settings"].map((name) => (
                <SelectItem key={name} value={name}>{name}</SelectItem>
              ))}
            </SelectContent>
          </Select>
          <div><Input type="date" value={from} onChange={(event) => setFrom(event.target.value)} /></div>
          <div><Input type="date" value={to} onChange={(event) => setTo(event.target.value)} /></div>
          <Button onClick={() => { setPage(1); load(); }}>Apply</Button>
        </div>

        {loading ? (
          <div className="py-20 text-center text-sm text-muted-foreground">Loading audit events...</div>
        ) : items.length === 0 ? (
          <div className="py-20 text-center text-muted-foreground">No audit events found</div>
        ) : (
          <div className="overflow-x-auto rounded-xl border bg-card">
            <table className="w-full text-sm">
              <thead><tr className="border-b bg-muted/40">
                <th className="px-4 py-3 text-left">Time</th><th className="px-4 py-3 text-left">Actor</th>
                <th className="px-4 py-3 text-left">Module</th><th className="px-4 py-3 text-left">Action</th>
                <th className="px-4 py-3 text-left">Target</th><th className="px-4 py-3 text-left">Result</th>
              </tr></thead>
              <tbody>
                {items.map((item) => (
                  <tr key={item.id} className="cursor-pointer border-b last:border-0 hover:bg-muted/20" onClick={() => openDetail(item.id)}>
                    <td className="px-4 py-3 text-xs text-muted-foreground">{item.created_at ?? item.timestamp}</td>
                    <td className="px-4 py-3"><p className="font-medium">{item.user_name ?? item.userName ?? "System"}</p><p className="text-xs text-muted-foreground">{item.userRole ?? "—"}</p></td>
                    <td className="px-4 py-3">{item.module ?? item.entity_type ?? "—"}</td>
                    <td className="px-4 py-3 font-mono text-xs">{item.action}</td>
                    <td className="px-4 py-3">{item.entity_type ?? "—"} #{item.entity_id ?? "—"}</td>
                    <td className="px-4 py-3"><Badge variant="outline">{item.result ?? "success"}</Badge></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        <div className="flex justify-end gap-2">
          <Button variant="outline" disabled={page <= 1} onClick={() => setPage((value) => value - 1)}>Previous</Button>
          <span className="px-3 py-2 text-sm text-muted-foreground">Page {page}</span>
          <Button variant="outline" disabled={items.length < 50} onClick={() => setPage((value) => value + 1)}>Next</Button>
        </div>
      </div>

      {detail && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
          <div className="w-full max-w-xl rounded-2xl bg-card shadow-2xl">
            <div className="flex items-center justify-between border-b px-5 py-3"><h2 className="font-bold">Audit event #{detail.id}</h2><button type="button" onClick={() => setDetail(null)}><X className="h-4 w-4" /></button></div>
            <div className="space-y-3 p-5 text-sm">
              <p><strong>Time:</strong> {detail.created_at ?? detail.timestamp}</p>
              <p><strong>Actor:</strong> {detail.user_name ?? detail.userName ?? "System"}</p>
              <p><strong>Module:</strong> {detail.module ?? detail.entity_type ?? "—"}</p>
              <p><strong>Action:</strong> {detail.action}</p>
              <p><strong>Target:</strong> {detail.entity_type ?? "—"} #{detail.entity_id ?? "—"}</p>
              <p><strong>Result:</strong> {detail.result ?? "success"}</p>
              {detail.old_values && <pre className="overflow-auto rounded bg-muted p-3 text-xs">{detail.old_values}</pre>}
              {detail.new_values && <pre className="overflow-auto rounded bg-muted p-3 text-xs">{detail.new_values}</pre>}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
