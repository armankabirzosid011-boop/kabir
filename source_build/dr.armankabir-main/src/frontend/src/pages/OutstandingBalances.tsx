import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { AlertTriangle, Download, RefreshCw, Search, Wallet } from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import { toast } from "sonner";
import { get } from "../lib/apiClient";

interface BalanceRow {
  invoice_id: number;
  invoice_number: string;
  invoice_date: string;
  due_date: string | null;
  patient_id: number;
  patient_name: string;
  register_number: string;
  phone: string | null;
  total_billed: number;
  total_paid: number;
  refunded_amount: number;
  advance_credit: number;
  balance_due: number;
  payment_status: "outstanding" | "partial" | "overdue";
  last_payment_date: string | null;
  currency: string;
  source_module: string | null;
}

export default function OutstandingBalances() {
  const [search, setSearch] = useState("");
  const [rows, setRows] = useState<BalanceRow[]>([]);
  const [loading, setLoading] = useState(true);

  async function loadBalances() {
    setLoading(true);
    try {
      const result = await get<{ items: BalanceRow[] }>("/payments/outstanding.php", {
        search: search || undefined,
      });
      setRows(result.items ?? []);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load outstanding balances");
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadBalances();
  }, []);

  const filtered = useMemo(() => {
    if (!search.trim()) return rows;
    const q = search.toLowerCase();
    return rows.filter((row) =>
      row.patient_name?.toLowerCase().includes(q) ||
      row.register_number?.toLowerCase().includes(q) ||
      row.invoice_number?.toLowerCase().includes(q) ||
      row.phone?.includes(q)
    );
  }, [rows, search]);

  const totalOutstanding = filtered.reduce((sum, row) => sum + Number(row.balance_due || 0), 0);
  const overdueCount = filtered.filter((row) => row.payment_status === "overdue").length;

  function exportCSV() {
    const headers = ["Patient", "Register No.", "Invoice", "Invoice Date", "Total", "Paid", "Refunded", "Balance", "Status"];
    const lines = filtered.map((row) => [
      row.patient_name,
      row.register_number,
      row.invoice_number,
      row.invoice_date,
      row.total_billed,
      row.total_paid,
      row.refunded_amount,
      row.balance_due,
      row.payment_status,
    ].map((value) => `"${String(value ?? "").replace(/"/g, '""')}"`).join(","));
    const blob = new Blob([[headers.join(","), ...lines].join("\n")], { type: "text/csv" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = `outstanding-balances-${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
    URL.revokeObjectURL(url);
  }

  return (
    <div className="min-h-screen bg-background" data-ocid="outstanding_balances.page">
      <div className="bg-red-600 text-white px-4 sm:px-6 py-5">
        <div className="max-w-6xl mx-auto">
          <div className="flex items-start justify-between gap-3">
            <div>
              <p className="text-red-200 text-xs">Finance</p>
              <h1 className="text-2xl font-black flex items-center gap-2">
                <Wallet className="h-6 w-6" /> Outstanding Balances
              </h1>
            </div>
            <Button size="sm" className="bg-white text-red-700 hover:bg-red-50" onClick={exportCSV}>
              <Download className="mr-1.5 h-4 w-4" /> CSV
            </Button>
          </div>
          <div className="mt-5 flex flex-wrap gap-4">
            <div className="rounded-xl bg-white/15 p-4">
              <p className="text-xs text-red-100">Total Outstanding</p>
              <p className="text-3xl font-black">৳ {totalOutstanding.toLocaleString("en-BD")}</p>
            </div>
            <div className="rounded-xl bg-white/15 p-4">
              <p className="text-xs text-red-100">Invoices</p>
              <p className="text-3xl font-black">{filtered.length}</p>
            </div>
            {overdueCount > 0 && (
              <div className="rounded-xl bg-red-800/40 p-4">
                <p className="text-xs text-red-200">Overdue</p>
                <p className="text-3xl font-black">{overdueCount}</p>
              </div>
            )}
          </div>
        </div>
      </div>

      <div className="mx-auto max-w-6xl space-y-4 px-4 py-6 sm:px-6">
        <div className="flex items-center gap-3">
          <div className="relative flex-1">
            <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              className="pl-9"
              placeholder="Search patient, register number or invoice"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
            />
          </div>
          <Button variant="outline" onClick={loadBalances}>
            <RefreshCw className="mr-1.5 h-4 w-4" /> Refresh
          </Button>
        </div>

        {loading ? (
          <div className="py-20 text-center text-sm text-muted-foreground">Loading outstanding balances...</div>
        ) : filtered.length === 0 ? (
          <div className="py-20 text-center text-muted-foreground" data-ocid="outstanding.empty_state">
            <Wallet className="mx-auto mb-3 h-12 w-12 opacity-20" />
            <p className="font-semibold">No outstanding balances</p>
          </div>
        ) : (
          <div className="overflow-x-auto rounded-xl border bg-card">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b bg-muted/40">
                  <th className="px-4 py-3 text-left">Patient</th>
                  <th className="px-4 py-3 text-left">Invoice</th>
                  <th className="px-4 py-3 text-right">Billed</th>
                  <th className="px-4 py-3 text-right">Paid</th>
                  <th className="px-4 py-3 text-right">Balance</th>
                  <th className="px-4 py-3 text-left">Status</th>
                </tr>
              </thead>
              <tbody>
                {filtered.map((row) => (
                  <tr key={row.invoice_id} className="border-b last:border-0">
                    <td className="px-4 py-3">
                      <p className="font-medium">{row.patient_name}</p>
                      <p className="text-xs text-muted-foreground">{row.register_number || "—"}</p>
                    </td>
                    <td className="px-4 py-3">
                      <p className="font-mono text-xs">{row.invoice_number}</p>
                      <p className="text-xs text-muted-foreground">{row.invoice_date}</p>
                    </td>
                    <td className="px-4 py-3 text-right">৳{Number(row.total_billed).toLocaleString("en-BD")}</td>
                    <td className="px-4 py-3 text-right">৳{Number(row.total_paid).toLocaleString("en-BD")}</td>
                    <td className="px-4 py-3 text-right font-semibold text-red-700">
                      ৳{Number(row.balance_due).toLocaleString("en-BD")}
                    </td>
                    <td className="px-4 py-3">
                      {row.payment_status === "overdue" ? (
                        <span className="inline-flex items-center gap-1 text-xs font-semibold text-red-600">
                          <AlertTriangle className="h-3 w-3" /> Overdue
                        </span>
                      ) : (
                        <span className="text-xs capitalize">{row.payment_status}</span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
