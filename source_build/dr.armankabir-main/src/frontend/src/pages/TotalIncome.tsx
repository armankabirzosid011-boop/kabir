import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { BarChart2, Download, RefreshCw, TrendingUp } from "lucide-react";
import { useEffect, useState } from "react";
import { toast } from "sonner";
import { get } from "../lib/apiClient";

interface IncomeReport {
  summary: {
    gross_charges: number;
    payments_received: number;
    completed_refunds: number;
    net_cash_received: number;
    outstanding_balance: number;
    advance_received: number;
    available_advance: number;
    transaction_count: number;
  };
  payment_methods: Array<{ payment_method: string; transaction_count: number; amount: number }>;
  revenue_by_category: Array<{ category: string; amount: number }>;
  daily_trend: Array<{ report_date: string; amount: number }>;
  reconciliation: {
    duplicate_receipt_references: number;
    orphan_allocations: number;
  };
  period: { from: string | null; to: string | null; timezone: string };
}

function todayIso() {
  return new Date().toISOString().slice(0, 10);
}

export default function TotalIncome() {
  const [from, setFrom] = useState(todayIso());
  const [to, setTo] = useState(todayIso());
  const [report, setReport] = useState<IncomeReport | null>(null);
  const [loading, setLoading] = useState(true);

  async function loadReport() {
    setLoading(true);
    try {
      const data = await get<IncomeReport>("/payments/total-income.php", {
        from,
        to,
      });
      setReport(data);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load income report");
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadReport();
  }, []);

  function exportCsv() {
    if (!report) return;
    const lines = [
      ["Metric", "Amount (BDT)"],
      ["Gross charges", report.summary.gross_charges],
      ["Payments received", report.summary.payments_received],
      ["Completed refunds", report.summary.completed_refunds],
      ["Net cash received", report.summary.net_cash_received],
      ["Outstanding balance", report.summary.outstanding_balance],
      ["Advance received", report.summary.advance_received],
      ["Available advance", report.summary.available_advance],
      [],
      ["Payment method", "Transactions", "Amount"],
      ...report.payment_methods.map((row) => [row.payment_method, row.transaction_count, row.amount]),
      [],
      ["Revenue category", "Amount"],
      ...report.revenue_by_category.map((row) => [row.category, row.amount]),
    ];
    const csv = lines.map((row) => row.map((value) => `"${String(value ?? "").replace(/"/g, '""')}"`).join(",")).join("\n");
    const url = URL.createObjectURL(new Blob([csv], { type: "text/csv" }));
    const anchor = document.createElement("a");
    anchor.href = url;
    anchor.download = `total-income-${from}-to-${to}.csv`;
    anchor.click();
    URL.revokeObjectURL(url);
  }

  const summary = report?.summary;
  const cards = summary ? [
    ["Gross charges", summary.gross_charges, "text-slate-700"],
    ["Payments received", summary.payments_received, "text-emerald-700"],
    ["Completed refunds", summary.completed_refunds, "text-rose-700"],
    ["Net cash received", summary.net_cash_received, "text-blue-700"],
    ["Outstanding balance", summary.outstanding_balance, "text-amber-700"],
    ["Advance received", summary.advance_received, "text-teal-700"],
  ] : [];

  return (
    <div className="min-h-screen bg-background">
      <div className="border-b bg-blue-50 px-4 py-5 md:px-6">
        <div className="mx-auto max-w-7xl">
          <div className="flex flex-wrap items-start justify-between gap-3">
            <div>
              <p className="text-xs font-medium text-blue-600">Financial Report</p>
              <h1 className="flex items-center gap-2 text-2xl font-black text-blue-900">
                <TrendingUp className="h-6 w-6" /> Total Income
              </h1>
            </div>
            <div className="flex gap-2">
              <Button variant="outline" onClick={loadReport}><RefreshCw className="mr-1.5 h-4 w-4" /> Refresh</Button>
              <Button onClick={exportCsv} disabled={!report}><Download className="mr-1.5 h-4 w-4" /> CSV</Button>
            </div>
          </div>
          <div className="mt-4 flex flex-wrap items-end gap-3">
            <div><Label>From</Label><Input type="date" value={from} onChange={(event) => setFrom(event.target.value)} /></div>
            <div><Label>To</Label><Input type="date" value={to} onChange={(event) => setTo(event.target.value)} /></div>
            <Button onClick={loadReport} disabled={loading}>Apply</Button>
          </div>
        </div>
      </div>

      <div className="mx-auto max-w-7xl space-y-5 px-4 py-6 md:px-6">
        {loading ? (
          <div className="py-20 text-center text-sm text-muted-foreground">Loading central financial report...</div>
        ) : !report ? (
          <div className="py-20 text-center text-muted-foreground">No report available</div>
        ) : (
          <>
            <div className="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
              {cards.map(([label, value, color]) => (
                <div key={String(label)} className="rounded-xl border bg-card p-4">
                  <p className="text-xs text-muted-foreground">{label}</p>
                  <p className={`mt-1 text-xl font-black ${color}`}>৳ {Number(value).toLocaleString("en-BD")}</p>
                </div>
              ))}
            </div>

            <div className="grid gap-4 md:grid-cols-2">
              <div className="rounded-xl border bg-card p-4">
                <h2 className="mb-3 flex items-center gap-2 font-semibold"><BarChart2 className="h-4 w-4" /> Payment methods</h2>
                {report.payment_methods.length === 0 ? (
                  <p className="text-sm text-muted-foreground">No successful payments in this period</p>
                ) : (
                  <div className="space-y-2">
                    {report.payment_methods.map((row) => (
                      <div key={row.payment_method} className="flex items-center justify-between border-b pb-2 text-sm last:border-0">
                        <span className="capitalize">{row.payment_method}</span>
                        <span className="font-semibold">৳ {Number(row.amount).toLocaleString("en-BD")} · {row.transaction_count}</span>
                      </div>
                    ))}
                  </div>
                )}
              </div>
              <div className="rounded-xl border bg-card p-4">
                <h2 className="mb-3 flex items-center gap-2 font-semibold"><BarChart2 className="h-4 w-4" /> Revenue by service category</h2>
                {report.revenue_by_category.length === 0 ? (
                  <p className="text-sm text-muted-foreground">No invoice items in this period</p>
                ) : (
                  <div className="space-y-2">
                    {report.revenue_by_category.map((row) => (
                      <div key={row.category} className="flex items-center justify-between border-b pb-2 text-sm last:border-0">
                        <span className="capitalize">{row.category}</span>
                        <span className="font-semibold">৳ {Number(row.amount).toLocaleString("en-BD")}</span>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            </div>

            <div className="grid gap-4 md:grid-cols-3">
              <div className="rounded-xl border bg-card p-4">
                <p className="text-xs text-muted-foreground">Available advance</p>
                <p className="mt-1 text-xl font-black text-teal-700">৳ {Number(summary?.available_advance ?? 0).toLocaleString("en-BD")}</p>
              </div>
              <div className="rounded-xl border bg-card p-4">
                <p className="text-xs text-muted-foreground">Transactions</p>
                <p className="mt-1 text-xl font-black">{summary?.transaction_count ?? 0}</p>
              </div>
              <div className="rounded-xl border bg-card p-4">
                <p className="text-xs text-muted-foreground">Timezone</p>
                <p className="mt-1 text-sm font-semibold">{report.period.timezone}</p>
              </div>
            </div>

            {(report.reconciliation.duplicate_receipt_references > 0 || report.reconciliation.orphan_allocations > 0) && (
              <div className="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800">
                Reconciliation requires review:
                {report.reconciliation.duplicate_receipt_references > 0 && ` ${report.reconciliation.duplicate_receipt_references} duplicate receipt reference(s).`}
                {report.reconciliation.orphan_allocations > 0 && ` ${report.reconciliation.orphan_allocations} orphan allocation(s).`}
              </div>
            )}
          </>
        )}
      </div>
    </div>
  );
}
