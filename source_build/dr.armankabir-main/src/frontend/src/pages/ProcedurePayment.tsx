import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { CheckCircle2, RefreshCw, Search, Stethoscope } from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import { toast } from "sonner";
import { get, post } from "../lib/apiClient";
import { useGetAllPatients } from "../hooks/useQueries";

interface ProcedureRow {
  id: number;
  patient_id: number;
  patient_name: string;
  register_number: string | null;
  procedure_name_snapshot: string;
  procedure_code_snapshot: string | null;
  category: string | null;
  ordering_provider_name: string | null;
  performing_provider_name: string | null;
  planned_at: string | null;
  clinical_status: string;
  fee_snapshot: number;
  invoice_id: number | null;
  paid: number;
  outstanding: number;
  payment_status: "paid" | "partial" | "unpaid";
}

interface ProcedureCatalogueRow {
  id: number;
  procedure_code: string | null;
  procedure_name: string;
  category: string | null;
  default_fee: number;
  provider_name: string | null;
}

export default function ProcedurePayment() {
  const patientQuery = useGetAllPatients();
  const [rows, setRows] = useState<ProcedureRow[]>([]);
  const [catalogue, setCatalogue] = useState<ProcedureCatalogueRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");
  const [patientId, setPatientId] = useState("");
  const [procedureId, setProcedureId] = useState("");
  const [selectedOrder, setSelectedOrder] = useState<number | null>(null);
  const [detail, setDetail] = useState<any | null>(null);
  const [paymentAmount, setPaymentAmount] = useState("");
  const [paymentMethod, setPaymentMethod] = useState("cash");
  const [plannedAt, setPlannedAt] = useState("");
  const [indication, setIndication] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [advanceId, setAdvanceId] = useState("");
  const [advanceAmount, setAdvanceAmount] = useState("");

  async function loadRows() {
    setLoading(true);
    try {
      const result = await get<{ items: ProcedureRow[] }>("/procedures/payment.php", {
        action: "list",
        search: search || undefined,
        patient_id: patientId || undefined,
        limit: "200",
      });
      setRows(result.items ?? []);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load procedures");
    } finally {
      setLoading(false);
    }
  }

  async function loadCatalogue() {
    try {
      const result = await get<{ items: ProcedureCatalogueRow[] }>("/procedures/payment.php", {
        action: "catalogue",
      });
      setCatalogue(result.items ?? []);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load procedure catalogue");
    }
  }

  useEffect(() => { loadRows(); loadCatalogue(); }, []);

  const patientOptions = useMemo(() => patientQuery.data ?? [], [patientQuery.data]);

  async function openDetail(orderId: number) {
    setSelectedOrder(orderId);
    setDetail(null);
    try {
      const result = await get<any>("/procedures/payment.php", { action: "detail", order_id: String(orderId) });
      setDetail(result);
      setPaymentAmount(String(result.outstanding || ""));
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load procedure detail");
      setSelectedOrder(null);
    }
  }

  async function createOrder() {
    if (!patientId || !procedureId) {
      toast.error("Select a patient and procedure");
      return;
    }
    setSubmitting(true);
    try {
      await post("/procedures/payment.php", {
        action: "create_order",
        patient_id: Number(patientId),
        procedure_id: Number(procedureId),
        planned_at: plannedAt || null,
        clinical_indication: indication || null,
        idempotency_key: `PROC-${patientId}-${procedureId}-${plannedAt || "now"}-${Date.now()}`,
      });
      await loadRows();
      toast.success("Central procedure order created");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to create procedure order");
    } finally {
      setSubmitting(false);
    }
  }

  async function ensureInvoice() {
    if (!selectedOrder) return;
    setSubmitting(true);
    try {
      await post("/procedures/payment.php", { action: "ensure_invoice", order_id: selectedOrder });
      await openDetail(selectedOrder);
      await loadRows();
      toast.success("Procedure invoice is ready");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to create procedure invoice");
    } finally {
      setSubmitting(false);
    }
  }

  async function recordPayment() {
    if (!selectedOrder) return;
    const amount = Number(paymentAmount);
    if (!Number.isFinite(amount) || amount <= 0) {
      toast.error("Enter a valid payment amount");
      return;
    }
    setSubmitting(true);
    try {
      await post("/procedures/payment.php", {
        action: "record_payment",
        order_id: selectedOrder,
        amount,
        payment_method: paymentMethod,
        idempotency_key: `PROC-PAY-${selectedOrder}-${Date.now()}`,
      });
      await openDetail(selectedOrder);
      await loadRows();
      toast.success("Procedure payment recorded");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to record procedure payment");
    } finally {
      setSubmitting(false);
    }
  }

  async function updateClinicalStatus(status: string) {
    if (!selectedOrder) return;
    setSubmitting(true);
    try {
      if (status === "cancelled") {
        await post("/procedures/payment.php", {
          action: "cancel",
          order_id: selectedOrder,
          reason: "Cancelled from Procedure Payment",
        });
      } else if (status === "approved") {
        await post("/procedures/payment.php", {
          action: "approve",
          order_id: selectedOrder,
        });
      } else if (status === "scheduled") {
        await post("/procedures/payment.php", {
          action: "schedule",
          order_id: selectedOrder,
          planned_at: detail?.order?.planned_at ?? new Date().toISOString(),
        });
      } else if (status === "completed") {
        await post("/procedures/payment.php", {
          action: "complete",
          order_id: selectedOrder,
        });
      } else {
        await post("/procedures/payment.php", {
          action: "update_clinical_status",
          order_id: selectedOrder,
          clinical_status: status,
        });
      }
      await openDetail(selectedOrder);
      await loadRows();
      toast.success("Clinical procedure status updated");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to update procedure status");
    } finally {
      setSubmitting(false);
    }

    async function applyAdvance() {
      if (!selectedOrder) return;
      const amount = Number(advanceAmount);
      const paymentId = Number(advanceId);
      if (!paymentId || !Number.isFinite(amount) || amount <= 0) {
        toast.error("Select an advance and enter a valid amount");
        return;
      }
      setSubmitting(true);
      try {
        await post("/procedures/payment.php", {
          action: "apply_advance",
          order_id: selectedOrder,
          advance_payment_id: paymentId,
          amount,
        });
        await openDetail(selectedOrder);
        await loadRows();
        toast.success("Procedure advance applied");
      } catch (error) {
        toast.error(error instanceof Error ? error.message : "Unable to apply procedure advance");
      } finally {
        setSubmitting(false);
      }
    }
  }

  return (
    <div className="min-h-screen bg-background">
      <div className="border-b border-orange-200 bg-orange-50 px-4 py-4 md:px-6">
        <div className="mx-auto max-w-7xl">
          <h1 className="flex items-center gap-2 text-xl font-bold text-orange-900">
            <Stethoscope className="h-5 w-5 text-orange-600" /> Procedure Payment
          </h1>
          <p className="mt-1 text-xs text-orange-700">Clinical procedure records and central financial transactions remain separate.</p>
        </div>
      </div>

      <div className="mx-auto max-w-7xl space-y-5 px-4 py-5 md:px-6">
        <div className="grid gap-3 rounded-xl border border-orange-200 bg-card p-4 md:grid-cols-5">
          <div><Label>Patient</Label>
            <Select value={patientId} onValueChange={setPatientId}>
              <SelectTrigger><SelectValue placeholder="Select patient" /></SelectTrigger>
              <SelectContent>
                {patientOptions.map((patient: any) => (
                  <SelectItem key={patient.id} value={String(patient.id)}>
                    {patient.fullName} {patient.registerNumber ? `· ${patient.registerNumber}` : ""}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <div><Label>Procedure</Label>
            <Select value={procedureId} onValueChange={setProcedureId}>
              <SelectTrigger><SelectValue placeholder="Select procedure" /></SelectTrigger>
              <SelectContent>
                {catalogue.map((procedure) => (
                  <SelectItem key={procedure.id} value={String(procedure.id)}>
                    {procedure.procedure_name} · ৳ {Number(procedure.default_fee).toLocaleString("en-BD")}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <div><Label>Planned date</Label><Input type="datetime-local" value={plannedAt} onChange={(event) => setPlannedAt(event.target.value)} /></div>
          <div><Label>Clinical indication</Label><Input value={indication} onChange={(event) => setIndication(event.target.value)} placeholder="Optional" /></div>
          <div className="flex items-end"><Button className="w-full bg-orange-600 text-white" disabled={submitting} onClick={createOrder}><CheckCircle2 className="mr-2 h-4 w-4" /> Create order</Button></div>
        </div>

        <div className="flex flex-wrap items-center gap-2 rounded-xl border p-3">
          <Search className="h-4 w-4 text-muted-foreground" />
          <Input className="min-w-48 flex-1" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Patient, register number or procedure" />
          <Button variant="outline" onClick={loadRows}><RefreshCw className="mr-1 h-4 w-4" /> Refresh</Button>
        </div>

        {loading ? (
          <div className="py-16 text-center text-sm text-muted-foreground">Loading procedure orders...</div>
        ) : rows.length === 0 ? (
          <div className="py-16 text-center text-muted-foreground"><Stethoscope className="mx-auto mb-3 h-10 w-10 opacity-30" /><p className="font-semibold">No procedure orders found</p></div>
        ) : (
          <div className="overflow-x-auto rounded-xl border bg-card">
            <table className="w-full text-sm">
              <thead><tr className="border-b bg-muted/40">
                <th className="px-4 py-3 text-left">Patient</th><th className="px-4 py-3 text-left">Procedure</th>
                <th className="px-4 py-3 text-left">Clinical status</th><th className="px-4 py-3 text-right">Fee</th>
                <th className="px-4 py-3 text-right">Outstanding</th><th className="px-4 py-3 text-right">Action</th>
              </tr></thead>
              <tbody>
                {rows.filter((row) =>
                  !search.trim() ||
                  row.patient_name?.toLowerCase().includes(search.toLowerCase()) ||
                  row.register_number?.toLowerCase().includes(search.toLowerCase()) ||
                  row.procedure_name_snapshot?.toLowerCase().includes(search.toLowerCase())
                ).map((row) => (
                  <tr key={row.id} className="border-b last:border-0">
                    <td className="px-4 py-3"><p className="font-medium">{row.patient_name}</p><p className="font-mono text-xs text-muted-foreground">{row.register_number || "—"}</p></td>
                    <td className="px-4 py-3"><p>{row.procedure_name_snapshot}</p><p className="text-xs text-muted-foreground">{row.procedure_code_snapshot || "—"}</p></td>
                    <td className="px-4 py-3"><Badge variant="outline">{row.clinical_status}</Badge></td>
                    <td className="px-4 py-3 text-right font-bold">৳ {Number(row.fee_snapshot).toLocaleString("en-BD")}</td>
                    <td className="px-4 py-3 text-right font-semibold text-orange-700">৳ {Number(row.outstanding).toLocaleString("en-BD")}</td>
                    <td className="px-4 py-3 text-right"><Button size="sm" variant="outline" onClick={() => openDetail(row.id)}>Open</Button></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {selectedOrder && detail && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
          <div className="w-full max-w-2xl rounded-2xl bg-card shadow-2xl">
            <div className="flex items-center justify-between border-b px-5 py-3">
              <h2 className="font-bold">Procedure order & central payment</h2>
              <button type="button" onClick={() => setSelectedOrder(null)} className="text-muted-foreground">Close</button>
            </div>
            <div className="space-y-4 p-5">
              <div className="grid grid-cols-2 gap-3 text-sm">
                <div><Label className="text-muted-foreground">Patient</Label><p className="font-semibold">{detail.order.patient_name}</p></div>
                <div><Label className="text-muted-foreground">Procedure</Label><p className="font-semibold">{detail.order.procedure_name_snapshot}</p></div>
                <div><Label className="text-muted-foreground">Clinical status</Label><p>{detail.order.clinical_status}</p></div>
                <div><Label className="text-muted-foreground">Outstanding</Label><p className="font-bold text-orange-700">৳ {Number(detail.outstanding).toLocaleString("en-BD")}</p></div>
              </div>
              <div className="flex flex-wrap gap-2">
                {["approved", "scheduled", "in_progress", "completed", "not_performed", "cancelled"].map((status) => (
                  <Button key={status} size="sm" variant="outline" disabled={submitting} onClick={() => updateClinicalStatus(status)}>{status.replace("_", " ")}</Button>
                ))}
              </div>
              {!detail.invoice ? (
                <Button className="w-full bg-orange-600 text-white" disabled={submitting} onClick={ensureInvoice}>Create or retrieve procedure invoice</Button>
              ) : (
                <div className="space-y-3">
                  <div className="grid grid-cols-2 gap-3">
                    <div><Label>Amount</Label><Input type="number" value={paymentAmount} onChange={(event) => setPaymentAmount(event.target.value)} /></div>
                    <div><Label>Payment method</Label>
                      <Select value={paymentMethod} onValueChange={setPaymentMethod}>
                        <SelectTrigger><SelectValue /></SelectTrigger>
                        <SelectContent>
                          <SelectItem value="cash">Cash</SelectItem>
                          <SelectItem value="bkash">bKash</SelectItem>
                          <SelectItem value="nagad">Nagad</SelectItem>
                          <SelectItem value="card">Card</SelectItem>
                          <SelectItem value="bank_transfer">Bank transfer</SelectItem>
                        </SelectContent>
                      </Select>
                    </div>
                  </div>
                  <Button className="w-full bg-orange-600 text-white" disabled={submitting || detail.outstanding <= 0} onClick={recordPayment}>Record central payment</Button>
                  {Array.isArray(detail.advances) && detail.advances.length > 0 && (
                    <div className="grid grid-cols-3 gap-2 rounded-lg border p-3">
                      <Select value={advanceId} onValueChange={setAdvanceId}>
                        <SelectTrigger><SelectValue placeholder="Existing advance" /></SelectTrigger>
                        <SelectContent>
                          {detail.advances.map((advance: any) => (
                            <SelectItem key={advance.id} value={String(advance.id)}>
                              {advance.transaction_reference || `PAY-${advance.id}`} · ৳ {Number(advance.unallocated_amount).toLocaleString("en-BD")}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                      <Input type="number" value={advanceAmount} onChange={(event) => setAdvanceAmount(event.target.value)} placeholder="Advance amount" />
                      <Button variant="outline" disabled={submitting} onClick={applyAdvance}>Apply advance</Button>
                    </div>
                  )}
                </div>
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
