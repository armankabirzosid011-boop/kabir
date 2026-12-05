import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { BanknoteIcon, CheckCircle2, Filter, Receipt, RefreshCw, Settings2, X } from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import { toast } from "sonner";
import { get, post } from "../lib/apiClient";

interface AppointmentPaymentRow {
  id: number;
  patient_id: number | null;
  request_number: string | null;
  appointment_date: string;
  appointment_time: string | null;
  type: string;
  status: string;
  doctor_id: number | null;
  patient_name: string;
  register_number: string | null;
  patient_phone: string | null;
  doctor_name: string | null;
  invoice_id: number | null;
  fee: number;
  total: number;
  paid: number;
  outstanding: number;
  payment_status: "paid" | "partial" | "unpaid";
}

interface FeeRow {
  id: number;
  doctor_id: number | null;
  doctor_name: string | null;
  appointment_type: string;
  fee: number;
}

const appointmentTypes = ["regular", "consultation", "follow-up", "emergency"];
const paymentMethods = [
  { value: "cash", label: "Cash" },
  { value: "bkash", label: "bKash" },
  { value: "nagad", label: "Nagad" },
  { value: "card", label: "Card" },
  { value: "bank_transfer", label: "Bank transfer" },
];

export default function AppointmentPayment() {
  const [rows, setRows] = useState<AppointmentPaymentRow[]>([]);
  const [fees, setFees] = useState<FeeRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");
  const [filterDate, setFilterDate] = useState("");
  const [filterStatus, setFilterStatus] = useState("all");
  const [showFees, setShowFees] = useState(false);
  const [selected, setSelected] = useState<AppointmentPaymentRow | null>(null);
  const [detail, setDetail] = useState<any | null>(null);
  const [paymentAmount, setPaymentAmount] = useState("");
  const [paymentMethod, setPaymentMethod] = useState("cash");
  const [submitting, setSubmitting] = useState(false);
  const [feeDoctorId, setFeeDoctorId] = useState("");
  const [feeType, setFeeType] = useState("regular");
  const [feeAmount, setFeeAmount] = useState("");
  const [advanceId, setAdvanceId] = useState("");
  const [advanceAmount, setAdvanceAmount] = useState("");

  async function loadRows() {
    setLoading(true);
    try {
      const result = await get<{ items: AppointmentPaymentRow[] }>("/appointments/payment.php", {
        action: "list",
        search: search || undefined,
        date: filterDate || undefined,
        payment_status: filterStatus === "all" ? undefined : filterStatus,
        limit: "200",
      });
      setRows(result.items ?? []);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load appointment payments");
    } finally {
      setLoading(false);
    }
  }

  async function loadFees() {
    try {
      const result = await get<{ items: FeeRow[] }>("/appointments/payment.php", { action: "fees" });
      setFees(result.items ?? []);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load appointment fees");
    }
  }

  useEffect(() => { loadRows(); }, [filterDate, filterStatus]);
  useEffect(() => { if (showFees) loadFees(); }, [showFees]);

  const filtered = useMemo(() => {
    if (!search.trim()) return rows;
    const q = search.toLowerCase();
    return rows.filter((row) =>
      row.patient_name?.toLowerCase().includes(q) ||
      row.register_number?.toLowerCase().includes(q) ||
      row.request_number?.toLowerCase().includes(q) ||
      row.doctor_name?.toLowerCase().includes(q)
    );
  }, [rows, search]);

  const today = new Date().toISOString().slice(0, 10);
  const todayRows = rows.filter((row) => row.appointment_date === today);
  const collectedToday = todayRows.reduce((sum, row) => sum + Number(row.paid || 0), 0);
  const pendingToday = todayRows.reduce((sum, row) => sum + Number(row.outstanding || 0), 0);

  async function openDetail(row: AppointmentPaymentRow) {
    setSelected(row);
    setDetail(null);
    setPaymentAmount("");
    try {
      const result = await get<any>("/appointments/payment.php", {
        action: "detail",
        appointment_id: String(row.id),
      });
      setDetail(result);
      setPaymentAmount(String(result.outstanding || ""));
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load appointment payment");
      setSelected(null);
    }
  }

  async function ensureInvoice() {
    if (!selected) return;
    setSubmitting(true);
    try {
      await post("/appointments/payment.php", { action: "ensure_invoice", appointment_id: selected.id });
      await openDetail(selected);
      await loadRows();
      toast.success("Appointment invoice is ready");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to create appointment invoice");
    } finally {
      setSubmitting(false);
    }
  }

  async function recordPayment() {
    if (!selected) return;
    const amount = Number(paymentAmount);
    if (!Number.isFinite(amount) || amount <= 0) {
      toast.error("Enter a valid payment amount");
      return;
    }
    setSubmitting(true);
    try {
      await post("/appointments/payment.php", {
        action: "record_payment",
        appointment_id: selected.id,
        amount,
        payment_method: paymentMethod,
        idempotency_key: `APT-PAY-${selected.id}-${Date.now()}`,
      });
      await openDetail(selected);
      await loadRows();
      toast.success("Central appointment payment recorded");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to record payment");
    } finally {
      setSubmitting(false);
    }
  }

  async function saveFee() {
    const amount = Number(feeAmount);
    if (!feeDoctorId || !Number.isFinite(amount) || amount < 0) {
      toast.error("Doctor ID and a valid fee are required");
      return;
    }

    async function applyAdvance() {
      if (!selected) return;
      const amount = Number(advanceAmount);
      const paymentId = Number(advanceId);
      if (!paymentId || !Number.isFinite(amount) || amount <= 0) {
        toast.error("Select an advance and enter a valid amount");
        return;
      }
      setSubmitting(true);
      try {
        await post("/appointments/payment.php", {
          action: "apply_advance",
          appointment_id: selected.id,
          advance_payment_id: paymentId,
          amount,
        });
        await openDetail(selected);
        await loadRows();
        toast.success("Patient advance applied");
      } catch (error) {
        toast.error(error instanceof Error ? error.message : "Unable to apply advance");
      } finally {
        setSubmitting(false);
      }
    }
    try {
      await post("/appointments/payment.php", {
        action: "manage_fee",
        doctor_id: Number(feeDoctorId),
        appointment_type: feeType,
        fee: amount,
        effective_start: new Date().toISOString().slice(0, 10),
        is_active: true,
      });
      setFeeAmount("");
      await loadFees();
      toast.success("Appointment fee saved");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to save appointment fee");
    }
  }

  return (
    <div className="min-h-screen bg-background">
      <div className="border-b border-green-200 bg-green-50 px-4 py-4 md:px-6">
        <div className="mx-auto max-w-7xl flex flex-wrap items-center justify-between gap-3">
          <div>
            <p className="text-xs font-medium text-green-600">Payment / পেমেন্ট</p>
            <h1 className="flex items-center gap-2 text-xl font-bold text-green-900">
              <BanknoteIcon className="h-5 w-5 text-green-600" /> Appointment Payment
            </h1>
          </div>
          <div className="flex gap-2">
            <Button variant="outline" onClick={() => setShowFees((value) => !value)} className="gap-1.5">
              <Settings2 className="h-4 w-4" /> Fee settings
            </Button>
            <Button variant="outline" onClick={loadRows} className="gap-1.5">
              <RefreshCw className="h-4 w-4" /> Refresh
            </Button>
          </div>
        </div>
      </div>

      <div className="mx-auto max-w-7xl space-y-5 px-4 py-5 md:px-6">
        <div className="grid grid-cols-2 gap-3">
          <div className="rounded-xl border border-green-200 bg-card p-4 text-center">
            <p className="mb-1 text-xs text-muted-foreground">Collected Today</p>
            <p className="text-2xl font-black text-green-600">৳ {collectedToday.toLocaleString("en-BD")}</p>
          </div>
          <div className="rounded-xl border border-amber-200 bg-card p-4 text-center">
            <p className="mb-1 text-xs text-muted-foreground">Pending Today</p>
            <p className="text-2xl font-black text-amber-500">৳ {pendingToday.toLocaleString("en-BD")}</p>
          </div>
        </div>

        {showFees && (
          <div className="space-y-3 rounded-xl border border-green-200 bg-green-50 p-4">
            <p className="text-sm font-semibold text-green-900">Central appointment fee configuration</p>
            <div className="grid gap-2 md:grid-cols-4">
              <Input value={feeDoctorId} onChange={(event) => setFeeDoctorId(event.target.value)} placeholder="Doctor user ID" />
              <Select value={feeType} onValueChange={setFeeType}>
                <SelectTrigger><SelectValue /></SelectTrigger>
                <SelectContent>{appointmentTypes.map((type) => <SelectItem key={type} value={type}>{type}</SelectItem>)}</SelectContent>
              </Select>
              <Input type="number" value={feeAmount} onChange={(event) => setFeeAmount(event.target.value)} placeholder="Fee (৳)" />
              <Button className="bg-green-600 text-white" onClick={saveFee}>Save fee</Button>
            </div>
            {fees.length > 0 && (
              <div className="grid gap-2 md:grid-cols-2">
                {fees.map((fee) => (
                  <div key={fee.id} className="rounded-lg border border-green-200 bg-white p-3 text-sm">
                    <strong>{fee.doctor_name || `Doctor ID ${fee.doctor_id}`}</strong>
                    <span className="ml-2 text-muted-foreground">{fee.appointment_type}</span>
                    <span className="float-right font-bold">৳ {Number(fee.fee).toLocaleString("en-BD")}</span>
                  </div>
                ))}
              </div>
            )}
          </div>
        )}

        <div className="flex flex-wrap items-center gap-2 rounded-xl border border-border bg-card p-3">
          <Filter className="h-4 w-4 text-muted-foreground" />
          <Input className="min-w-48 flex-1" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Patient, register, reference or doctor" />
          <Input type="date" value={filterDate} onChange={(event) => setFilterDate(event.target.value)} className="w-40" />
          <Select value={filterStatus} onValueChange={setFilterStatus}>
            <SelectTrigger className="w-36"><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All status</SelectItem>
              <SelectItem value="paid">Paid</SelectItem>
              <SelectItem value="partial">Partial</SelectItem>
              <SelectItem value="unpaid">Unpaid</SelectItem>
            </SelectContent>
          </Select>
        </div>

        {loading ? (
          <div className="py-16 text-center text-sm text-muted-foreground">Loading appointments...</div>
        ) : filtered.length === 0 ? (
          <div className="py-16 text-center text-muted-foreground">
            <BanknoteIcon className="mx-auto mb-3 h-10 w-10 opacity-30" />
            <p className="font-semibold">No appointments found</p>
          </div>
        ) : (
          <div className="overflow-x-auto rounded-xl border bg-card">
            <table className="w-full text-sm">
              <thead><tr className="border-b bg-muted/40">
                <th className="px-4 py-3 text-left">Patient</th><th className="px-4 py-3 text-left">Date</th>
                <th className="px-4 py-3 text-left">Doctor</th><th className="px-4 py-3 text-right">Fee</th>
                <th className="px-4 py-3 text-right">Outstanding</th><th className="px-4 py-3 text-left">Status</th>
                <th className="px-4 py-3 text-right">Actions</th>
              </tr></thead>
              <tbody>
                {filtered.map((row) => (
                  <tr key={row.id} className="border-b last:border-0">
                    <td className="px-4 py-3"><p className="font-medium">{row.patient_name}</p><p className="font-mono text-xs text-muted-foreground">{row.register_number || row.request_number || "—"}</p></td>
                    <td className="px-4 py-3 text-xs text-muted-foreground">{row.appointment_date}</td>
                    <td className="px-4 py-3 text-xs">{row.doctor_name || "—"}</td>
                    <td className="px-4 py-3 text-right font-bold">৳ {Number(row.fee).toLocaleString("en-BD")}</td>
                    <td className="px-4 py-3 text-right font-semibold">৳ {Number(row.outstanding).toLocaleString("en-BD")}</td>
                    <td className="px-4 py-3"><Badge className={row.payment_status === "paid" ? "bg-emerald-100 text-emerald-700" : row.payment_status === "partial" ? "bg-blue-100 text-blue-700" : "bg-amber-100 text-amber-700"}>{row.payment_status}</Badge></td>
                    <td className="px-4 py-3 text-right"><Button size="sm" variant="outline" onClick={() => openDetail(row)}><Receipt className="mr-1 h-3 w-3" /> Payment</Button></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {selected && detail && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
          <div className="w-full max-w-xl rounded-2xl bg-card shadow-2xl">
            <div className="flex items-center justify-between border-b px-5 py-3"><h2 className="font-bold">Appointment payment</h2><button type="button" onClick={() => setSelected(null)}><X className="h-4 w-4" /></button></div>
            <div className="space-y-4 p-5">
              <div className="grid grid-cols-2 gap-3 text-sm">
                <div><Label className="text-muted-foreground">Patient</Label><p className="font-semibold">{detail.appointment.patient_name}</p></div>
                <div><Label className="text-muted-foreground">Registration</Label><p className="font-mono">{detail.appointment.register_number || "—"}</p></div>
                <div><Label className="text-muted-foreground">Doctor</Label><p>{detail.appointment.doctor_name || "—"}</p></div>
                <div><Label className="text-muted-foreground">Appointment</Label><p>{detail.appointment.appointment_date} · {detail.appointment.type}</p></div>
              </div>
              <div className="grid grid-cols-3 gap-3 rounded-xl border p-3 text-center text-sm">
                <div><p className="text-xs text-muted-foreground">Fee</p><p className="font-bold">৳ {Number(detail.fee.amount).toLocaleString("en-BD")}</p></div>
                <div><p className="text-xs text-muted-foreground">Previously paid</p><p className="font-bold">৳ {Number(detail.previously_paid).toLocaleString("en-BD")}</p></div>
                <div><p className="text-xs text-muted-foreground">Outstanding</p><p className="font-bold text-amber-600">৳ {Number(detail.outstanding).toLocaleString("en-BD")}</p></div>
              </div>
              {!detail.invoice ? (
                <Button className="w-full bg-green-600 text-white" disabled={submitting} onClick={ensureInvoice}>Create or retrieve appointment invoice</Button>
              ) : (
                <div className="space-y-3">
                  <div className="grid grid-cols-2 gap-3">
                    <div><Label>Amount</Label><Input type="number" value={paymentAmount} onChange={(event) => setPaymentAmount(event.target.value)} /></div>
                    <div><Label>Payment method</Label><Select value={paymentMethod} onValueChange={setPaymentMethod}><SelectTrigger><SelectValue /></SelectTrigger><SelectContent>{paymentMethods.map((method) => <SelectItem key={method.value} value={method.value}>{method.label}</SelectItem>)}</SelectContent></Select></div>
                  </div>
                  <Button className="w-full bg-green-600 text-white" disabled={submitting || detail.outstanding <= 0} onClick={recordPayment}><CheckCircle2 className="mr-2 h-4 w-4" /> Record central payment</Button>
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
