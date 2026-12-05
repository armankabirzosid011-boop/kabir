import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Banknote, PlusCircle, RefreshCw } from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import { toast } from "sonner";
import { get, post } from "../lib/apiClient";
import { useGetAllPatients } from "../hooks/useQueries";

interface Category {
  id: number;
  category_name: string;
  description: string | null;
  default_amount: number | null;
  amount_mode: "fixed" | "editable";
  patient_required: number;
  invoice_required: number;
}

interface PaymentRow {
  id: number;
  patient_id: number | null;
  patient_name: string | null;
  register_number: string | null;
  transaction_reference: string | null;
  payment_type: string;
  amount: number;
  unallocated_amount: number | null;
  payment_method: string;
  payment_date: string;
  status: string;
  notes: string | null;
  receipt_number: string | null;
}

export default function OtherPayment() {
  const patientQuery = useGetAllPatients();
  const [tab, setTab] = useState<"new" | "advance" | "history">("new");
  const [categories, setCategories] = useState<Category[]>([]);
  const [payments, setPayments] = useState<PaymentRow[]>([]);
  const [categoryId, setCategoryId] = useState("");
  const [patientId, setPatientId] = useState("");
  const [amount, setAmount] = useState("");
  const [method, setMethod] = useState("cash");
  const [notes, setNotes] = useState("");
  const [search, setSearch] = useState("");
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);

  const patients = useMemo(() => patientQuery.data ?? [], [patientQuery.data]);

  async function loadCategories() {
    try {
      const result = await get<{ items: Category[] }>("/financial/other-payments.php", { action: "categories" });
      setCategories(result.items ?? []);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load payment categories");
    }
  }

  async function loadPayments() {
    setLoading(true);
    try {
      const result = await get<{ items: PaymentRow[] }>("/financial/other-payments.php", {
        action: "history",
        search: search || undefined,
        patient_id: patientId || undefined,
        limit: "200",
      });
      setPayments(result.items ?? []);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load payment history");
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadCategories();
    loadPayments();
  }, []);

  async function recordPayment() {
    const value = Number(amount);
    if (!categoryId) {
      toast.error("Select a payment category");
      return;
    }
    if (!Number.isFinite(value) || value <= 0) {
      toast.error("Enter a valid positive amount");
      return;
    }
    const category = categories.find((item) => item.id === Number(categoryId));
    if (category?.patient_required === 1 && !patientId) {
      toast.error("Select a patient for this payment");
      return;
    }
    setSubmitting(true);
    try {
      await post("/financial/other-payments.php", {
        action: tab === "advance" ? "receive_advance" : "record_payment",
        category_id: tab === "advance" ? undefined : Number(categoryId),
        patient_id: patientId ? Number(patientId) : null,
        amount: value,
        payment_method: method,
        notes,
        payment_date: new Date().toISOString(),
        idempotency_key: `OTHER-${tab}-${Date.now()}`,
      });
      setAmount("");
      setNotes("");
      await loadPayments();
      toast.success(tab === "advance" ? "Patient advance received" : "Other payment recorded");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to record payment");
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className="mx-auto max-w-5xl space-y-5 px-4 py-6" data-ocid="other_payment.page">
      <div className="flex items-center gap-3">
        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100">
          <PlusCircle className="h-5 w-5 text-amber-700" />
        </div>
        <div>
          <h1 className="text-xl font-bold">Other Payment</h1>
          <p className="text-sm text-muted-foreground">Miscellaneous charges and patient advances</p>
        </div>
      </div>

      <div className="flex gap-2 border-b">
        {(["new", "advance", "history"] as const).map((item) => (
          <button
            key={item}
            type="button"
            onClick={() => setTab(item)}
            className={`border-b-2 px-4 py-2 text-sm font-medium ${tab === item ? "border-primary text-primary" : "border-transparent text-muted-foreground"}`}
          >
            {item === "new" ? "New Receipt" : item === "advance" ? "Advance Deposit" : "History"}
          </button>
        ))}
      </div>

      {(tab === "new" || tab === "advance") && (
        <div className="space-y-4 rounded-2xl border bg-card p-5">
          {tab === "new" ? (
            <div>
              <Label>Payment category</Label>
              <Select value={categoryId} onValueChange={(value) => {
                setCategoryId(value);
                const category = categories.find((item) => item.id === Number(value));
                if (category?.amount_mode === "fixed" && category.default_amount != null) {
                  setAmount(String(category.default_amount));
                }
              }}>
                <SelectTrigger><SelectValue placeholder="Select category" /></SelectTrigger>
                <SelectContent>
                  {categories.map((category) => (
                    <SelectItem key={category.id} value={String(category.id)}>
                      {category.category_name}{category.default_amount != null ? ` · ৳${Number(category.default_amount).toLocaleString("en-BD")}` : ""}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          ) : (
            <div className="flex items-center gap-3 rounded-xl border border-teal-200 bg-teal-50 p-4">
              <Banknote className="h-5 w-5 text-teal-600" />
              <p className="text-sm font-semibold text-teal-800">Receive a patient advance for later allocation</p>
            </div>
          )}

          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <Label>Patient</Label>
              <Select value={patientId} onValueChange={setPatientId}>
                <SelectTrigger><SelectValue placeholder="Select patient" /></SelectTrigger>
                <SelectContent>
                  {patients.map((patient: any) => (
                    <SelectItem key={patient.id} value={String(patient.id)}>
                      {patient.fullName}{patient.registerNumber ? ` · ${patient.registerNumber}` : ""}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
            <div>
              <Label>Amount (৳)</Label>
              <Input type="number" min="1" value={amount} onChange={(event) => setAmount(event.target.value)} />
            </div>
            <div>
              <Label>Payment method</Label>
              <Select value={method} onValueChange={setMethod}>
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
            <div>
              <Label>Notes</Label>
              <Input value={notes} onChange={(event) => setNotes(event.target.value)} placeholder="Optional" />
            </div>
          </div>
          <Button className="w-full" disabled={submitting} onClick={recordPayment}>
            {tab === "advance" ? "Receive advance" : "Record payment"}
          </Button>
        </div>
      )}

      {tab === "history" && (
        <div className="space-y-4">
          <div className="flex gap-2">
            <Input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search reference, receipt or patient" />
            <Button variant="outline" onClick={loadPayments}><RefreshCw className="mr-1 h-4 w-4" /> Refresh</Button>
          </div>
          {loading ? (
            <p className="py-16 text-center text-sm text-muted-foreground">Loading payment history...</p>
          ) : payments.length === 0 ? (
            <p className="py-16 text-center text-muted-foreground">No other payments found</p>
          ) : (
            <div className="overflow-x-auto rounded-xl border">
              <table className="w-full text-sm">
                <thead><tr className="border-b bg-muted/40">
                  <th className="px-4 py-3 text-left">Patient</th>
                  <th className="px-4 py-3 text-left">Reference</th>
                  <th className="px-4 py-3 text-left">Type</th>
                  <th className="px-4 py-3 text-right">Amount</th>
                  <th className="px-4 py-3 text-left">Status</th>
                </tr></thead>
                <tbody>
                  {payments.map((payment) => (
                    <tr key={payment.id} className="border-b last:border-0">
                      <td className="px-4 py-3"><p className="font-medium">{payment.patient_name || "Non-patient payment"}</p><p className="text-xs text-muted-foreground">{payment.register_number || "—"}</p></td>
                      <td className="px-4 py-3 font-mono text-xs">{payment.receipt_number || payment.transaction_reference || "—"}</td>
                      <td className="px-4 py-3"><Badge variant="outline">{payment.payment_type}</Badge></td>
                      <td className="px-4 py-3 text-right font-bold">৳ {Number(payment.amount).toLocaleString("en-BD")}</td>
                      <td className="px-4 py-3">{payment.status}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
