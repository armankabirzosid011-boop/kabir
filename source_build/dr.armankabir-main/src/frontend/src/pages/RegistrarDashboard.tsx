import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { BedDouble, CheckCircle2, Plus, RefreshCw, Search, ShieldCheck, Users, X } from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import { toast } from "sonner";
import { get, post } from "../lib/apiClient";
import { useNavigate } from "@tanstack/react-router";
import { useRolePermissions } from "../hooks/useRolePermissions";

interface AdmissionRow {
  id: number;
  patient_id: number;
  patient_name: string;
  patient_phone: string | null;
  admission_date: string;
  discharge_date: string | null;
  ward: string | null;
  bed_number: string | null;
  department: string | null;
  doctor_name: string | null;
  admitting_doctor: number | null;
  status: string;
  diagnosis_at_admission: string | null;
  register_number?: string | null;
}

interface BedRow {
  id: number;
  bed_number: string;
  ward: string | null;
  department: string | null;
  status: string;
  patient_name: string | null;
  current_patient_id: number | null;
}

interface PatientRow {
  id: number;
  full_name: string;
  register_number: string | null;
  phone: string | null;
  gender: string;
  date_of_birth: string | null;
  registration_complete: number;
}

export default function RegistrarDashboard() {
  const permissions = useRolePermissions();
  const navigate = useNavigate();
  const [admissions, setAdmissions] = useState<AdmissionRow[]>([]);
  const [beds, setBeds] = useState<BedRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState("all");
  const [wardFilter, setWardFilter] = useState("all");
  const [showNew, setShowNew] = useState(false);
  const [selectedAdmission, setSelectedAdmission] = useState<AdmissionRow | null>(null);
  const [selectedBed, setSelectedBed] = useState("");
  const [patientSearch, setPatientSearch] = useState("");
  const [patientMatches, setPatientMatches] = useState<PatientRow[]>([]);
  const [selectedPatient, setSelectedPatient] = useState<PatientRow | null>(null);
  const [admissionReason, setAdmissionReason] = useState("");
  const [department, setDepartment] = useState("");
  const [ward, setWard] = useState("");
  const [admissionDate, setAdmissionDate] = useState(new Date().toISOString().slice(0, 16));
  const [submitting, setSubmitting] = useState(false);
  const [showRegister, setShowRegister] = useState(false);
  const [newPatientName, setNewPatientName] = useState("");
  const [newPatientGender, setNewPatientGender] = useState("male");
  const [newPatientPhone, setNewPatientPhone] = useState("");
  const [newPatientDob, setNewPatientDob] = useState("");

  async function loadAdmissions() {
    setLoading(true);
    try {
      const result = await get<{ items: AdmissionRow[] }>("/admissions/list.php", {
        limit: "200",
        status: statusFilter === "all" ? undefined : statusFilter,
        ward: wardFilter === "all" ? undefined : wardFilter,
        search: search.trim() || undefined,
      });
      setAdmissions(result.items ?? []);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load admissions");
    } finally {
      setLoading(false);
    }
  }

  async function loadBeds() {
    try {
      const result = await get<{ items: BedRow[] }>("/beds/list.php", { limit: "500" });
      setBeds(result.items ?? []);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to load beds");
    }
  }

  useEffect(() => {
    loadAdmissions();
    loadBeds();
  }, [statusFilter, wardFilter, search]);

  const wards = useMemo(
    () => [...new Set(beds.map((bed) => bed.ward).filter((value): value is string => Boolean(value)))],
    [beds],
  );
  const availableBeds = useMemo(
    () => beds.filter((bed) => bed.status === "available"),
    [beds],
  );
  const filteredAdmissions = useMemo(() => {
    return admissions.filter((admission) => {
      if (wardFilter !== "all" && admission.ward !== wardFilter) return false;
      if (!search.trim()) return true;
      const query = search.toLowerCase();
      return (
        admission.patient_name?.toLowerCase().includes(query) ||
        admission.register_number?.toLowerCase().includes(query) ||
        admission.bed_number?.toLowerCase().includes(query)
      );
    });
  }, [admissions, search, wardFilter]);

  async function searchPatients() {
    if (!patientSearch.trim()) {
      toast.error("Enter a patient name or register number");
      return;
    }
    try {
      const result = await get<{ items: PatientRow[] }>("/patients/list.php", {
        search: patientSearch,
        limit: "20",
      });
      setPatientMatches(result.items ?? []);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to search patients");
    }
  }

  async function registerPatient() {
    if (!permissions.canRegisterPatients) {
      toast.error("You do not have permission to register patients");
      return;
    }
    if (!newPatientName.trim()) {
      toast.error("Patient name is required");
      return;
    }
    setSubmitting(true);
    try {
      const patient = await post<PatientRow>("/patients/create.php", {
        fullName: newPatientName.trim(),
        gender: newPatientGender,
        phone: newPatientPhone.trim() || null,
        dateOfBirth: newPatientDob || null,
        patientType: "outdoor",
        registrationComplete: true,
      });
      setSelectedPatient(patient);
      setShowRegister(false);
      setNewPatientName("");
      setNewPatientPhone("");
      setNewPatientDob("");
      toast.success("Central patient registered; no admission was created");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to register patient");
    } finally {
      setSubmitting(false);
    }
  }

  async function createAdmission() {
    if (!selectedPatient) {
      toast.error("Select or verify a patient");
      return;
    }
    if (!admissionReason.trim()) {
      toast.error("Admission reason is required");
      return;
    }
    setSubmitting(true);
    try {
      await post("/admissions/create.php", {
        patientId: selectedPatient.id,
        admissionDate,
        ward,
        department,
        diagnosis: admissionReason,
        bedId: selectedBed ? Number(selectedBed) : null,
      });
      setShowNew(false);
      setSelectedPatient(null);
      setSelectedBed("");
      setAdmissionReason("");
      setWard("");
      setDepartment("");
      await Promise.all([loadAdmissions(), loadBeds()]);
      toast.success("Central admission created");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to create admission");
    } finally {
      setSubmitting(false);
    }
  }

  async function transferBed() {
    if (!selectedAdmission || !selectedBed) return;
    setSubmitting(true);
    try {
      await post("/beds/transfer.php", {
        admissionId: selectedAdmission.id,
        bedId: Number(selectedBed),
      });
      setSelectedAdmission(null);
      setSelectedBed("");
      await Promise.all([loadAdmissions(), loadBeds()]);
      toast.success("Bed transfer completed");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to transfer bed");
    } finally {
      setSubmitting(false);
    }
  }

  async function dischargeAdmission() {
    if (!selectedAdmission) return;
    setSubmitting(true);
    try {
      await post("/admissions/discharge.php", {
        id: selectedAdmission.id,
        dischargeSummary: "Discharge processed from Registrar Dashboard",
      });
      setSelectedAdmission(null);
      await Promise.all([loadAdmissions(), loadBeds()]);
      toast.success("Admission discharged and bed released");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to discharge admission");
    } finally {
      setSubmitting(false);
    }
  }

  if (
    !permissions.canViewAllAdmittedPatients &&
    !permissions.canViewDepartmentPatients &&
    permissions.canManageAdmissions === false
  ) {
    return (
      <div className="mx-auto mt-16 max-w-md p-8 text-center">
        <ShieldCheck className="mx-auto mb-3 h-12 w-12 text-muted-foreground" />
        <h2 className="mb-2 text-lg font-bold">Access Restricted</h2>
        <p className="text-sm text-muted-foreground">This page requires registrar or administrator access.</p>
        <Button className="mt-4" variant="outline" onClick={() => navigate({ to: "/Dashboard" })}>Go to Dashboard</Button>
      </div>
    );
  }

  const admittedCount = admissions.filter((row) => row.status === "admitted").length;
  const dischargedCount = admissions.filter((row) => row.status === "discharged").length;
  const pendingCount = admissions.filter((row) => row.status === "pending").length;
  const bedAwaitingCount = admissions.filter((row) => !row.bed_number && row.status !== "discharged").length;
  const consultantAwaitingCount = admissions.filter((row) => !row.admitting_doctor && row.status !== "discharged").length;

  return (
    <div className="flex min-h-0 flex-col bg-background" data-ocid="registrar.page">
      <div className="flex-shrink-0 border-b border-border bg-card px-4 py-3">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-2">
            <Users className="h-5 w-5 text-green-700" />
            <div><h1 className="text-base font-bold">Registrar Admissions</h1><p className="text-xs text-muted-foreground">{admittedCount} admitted · {pendingCount} pending · {bedAwaitingCount} await bed · {consultantAwaitingCount} await consultant</p></div>
          </div>
          <div className="flex gap-2">
            <Button variant="outline" size="sm" onClick={() => { loadAdmissions(); loadBeds(); }}><RefreshCw className="mr-1 h-4 w-4" /> Refresh</Button>
            {permissions.canManageAdmissions !== false && (
              <Button size="sm" className="bg-green-700 hover:bg-green-800" onClick={() => setShowNew(true)}><Plus className="mr-1 h-4 w-4" /> New Admission</Button>
            )}
          </div>
        </div>
        <div className="mt-3 flex flex-wrap items-center gap-2">
          <div className="relative min-w-[180px] flex-1">
            <Search className="absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
            <Input placeholder="Search patient, bed or register no." value={search} onChange={(event) => setSearch(event.target.value)} className="h-8 pl-8 text-xs" />
          </div>
          <Select value={statusFilter} onValueChange={setStatusFilter}>
            <SelectTrigger className="h-8 w-36 text-xs"><SelectValue placeholder="Status" /></SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All statuses</SelectItem>
              <SelectItem value="admitted">Admitted</SelectItem>
              <SelectItem value="pending">Pending</SelectItem>
              <SelectItem value="discharging">Discharging</SelectItem>
              <SelectItem value="discharged">Discharged</SelectItem>
            </SelectContent>
          </Select>
          <Select value={wardFilter} onValueChange={setWardFilter}>
            <SelectTrigger className="h-8 w-32 text-xs"><SelectValue placeholder="Ward" /></SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All wards</SelectItem>
              {wards.map((item) => <SelectItem key={item} value={item}>{item}</SelectItem>)}
            </SelectContent>
          </Select>
          <Badge variant="outline" className="h-8 px-2.5 text-xs">{filteredAdmissions.length} shown</Badge>
        </div>
      </div>

      <div className="flex-1 overflow-y-auto p-4">
        {loading ? (
          <div className="py-16 text-center text-sm text-muted-foreground">Loading central admissions...</div>
        ) : filteredAdmissions.length === 0 ? (
          <div className="py-16 text-center text-muted-foreground"><BedDouble className="mx-auto mb-3 h-12 w-12 opacity-30" /><p className="font-semibold">No admissions match the filters</p></div>
        ) : (
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            {filteredAdmissions.map((admission) => (
              <button key={admission.id} type="button" onClick={() => setSelectedAdmission(admission)} className="rounded-xl border bg-card p-4 text-left hover:border-green-400">
                <div className="flex items-start justify-between gap-2">
                  <div><p className="font-semibold">{admission.patient_name}</p><p className="text-xs text-muted-foreground">Admission #{admission.id}</p></div>
                  <Badge variant="outline" className="capitalize">{admission.status}</Badge>
                </div>
                <div className="mt-3 grid grid-cols-2 gap-2 text-xs text-muted-foreground">
                  <span>{admission.admission_date}</span><span>{admission.department || "No department"}</span>
                  <span className="flex items-center gap-1"><BedDouble className="h-3 w-3" /> {admission.bed_number || "No bed"}</span>
                  <span>{admission.doctor_name || "No consultant"}</span>
                </div>
              </button>
            ))}
          </div>
        )}
      </div>

      {showNew && (
        <Dialog open onOpenChange={(open) => !open && setShowNew(false)}>
          <DialogContent className="max-w-2xl">
            <DialogHeader><DialogTitle>New Central Admission</DialogTitle></DialogHeader>
            <div className="space-y-4">
              <div className="flex gap-2">
                <Input value={patientSearch} onChange={(event) => setPatientSearch(event.target.value)} placeholder="Search patient name or register number" />
                <Button variant="outline" onClick={searchPatients}>Search</Button>
                {permissions.canRegisterPatients && (
                  <Button variant="outline" onClick={() => setShowRegister((current) => !current)}>Register New</Button>
                )}
              </div>
              {showRegister && (
                <div className="grid gap-3 rounded-lg border p-3 md:grid-cols-2">
                  <div><Label>Full name *</Label><Input value={newPatientName} onChange={(event) => setNewPatientName(event.target.value)} /></div>
                  <div><Label>Gender *</Label><Select value={newPatientGender} onValueChange={setNewPatientGender}><SelectTrigger><SelectValue /></SelectTrigger><SelectContent><SelectItem value="male">Male</SelectItem><SelectItem value="female">Female</SelectItem><SelectItem value="other">Other</SelectItem></SelectContent></Select></div>
                  <div><Label>Phone</Label><Input value={newPatientPhone} onChange={(event) => setNewPatientPhone(event.target.value)} /></div>
                  <div><Label>Date of birth</Label><Input type="date" value={newPatientDob} onChange={(event) => setNewPatientDob(event.target.value)} /></div>
                  <div className="md:col-span-2 flex justify-end"><Button disabled={submitting} onClick={registerPatient}>Register Central Patient</Button></div>
                </div>
              )}
              {patientMatches.length > 0 && (
                <div className="max-h-40 space-y-2 overflow-y-auto">
                  {patientMatches.map((patient) => (
                    <button key={patient.id} type="button" onClick={() => setSelectedPatient(patient)} className={`w-full rounded-lg border p-3 text-left ${selectedPatient?.id === patient.id ? "border-green-500 bg-green-50" : ""}`}>
                      <p className="font-semibold">{patient.full_name}</p>
                      <p className="text-xs text-muted-foreground">{patient.register_number || "No register number"} · Patient #{patient.id}</p>
                    </button>
                  ))}
                </div>
              )}
              {selectedPatient && <p className="text-sm font-semibold text-green-700">Selected: {selectedPatient.full_name}</p>}
              <div className="grid gap-3 md:grid-cols-2">
                <div><Label>Admission date/time</Label><Input type="datetime-local" value={admissionDate} onChange={(event) => setAdmissionDate(event.target.value)} /></div>
                <div><Label>Ward</Label><Input value={ward} onChange={(event) => setWard(event.target.value)} placeholder="Ward" /></div>
                <div><Label>Department</Label><Input value={department} onChange={(event) => setDepartment(event.target.value)} placeholder="Department" /></div>
                <div><Label>Available bed</Label><Select value={selectedBed} onValueChange={setSelectedBed}><SelectTrigger><SelectValue placeholder="Optional bed" /></SelectTrigger><SelectContent>{availableBeds.map((bed) => <SelectItem key={bed.id} value={String(bed.id)}>{bed.bed_number} · {bed.ward || "General"}</SelectItem>)}</SelectContent></Select></div>
              </div>
              <div><Label>Admission reason *</Label><Input value={admissionReason} onChange={(event) => setAdmissionReason(event.target.value)} placeholder="Reason" /></div>
              <div className="flex justify-end gap-2"><Button variant="outline" onClick={() => setShowNew(false)}><X className="mr-1 h-4 w-4" /> Cancel</Button><Button disabled={submitting} className="bg-green-700" onClick={createAdmission}><CheckCircle2 className="mr-1 h-4 w-4" /> Create Admission</Button></div>
            </div>
          </DialogContent>
        </Dialog>
      )}

      {selectedAdmission && (
        <Dialog open onOpenChange={(open) => !open && setSelectedAdmission(null)}>
          <DialogContent className="max-w-xl">
            <DialogHeader><DialogTitle>Admission #{selectedAdmission.id}</DialogTitle></DialogHeader>
            <div className="space-y-4">
              <div className="grid grid-cols-2 gap-3 text-sm">
                <div><Label className="text-muted-foreground">Patient</Label><p className="font-semibold">{selectedAdmission.patient_name}</p></div>
                <div><Label className="text-muted-foreground">Status</Label><p className="capitalize">{selectedAdmission.status}</p></div>
                <div><Label className="text-muted-foreground">Bed</Label><p>{selectedAdmission.bed_number || "Unassigned"}</p></div>
                <div><Label className="text-muted-foreground">Department</Label><p>{selectedAdmission.department || "—"}</p></div>
                <div><Label className="text-muted-foreground">Admission ID</Label><p>#{selectedAdmission.id}</p></div>
                <div><Label className="text-muted-foreground">Patient ID</Label><p>#{selectedAdmission.patient_id}</p></div>
              </div>
              <Button variant="outline" size="sm" onClick={() => { window.location.href = `/PatientProfile?id=${selectedAdmission.patient_id}`; }}>
                Open Central Patient Profile
              </Button>
              {selectedAdmission.status !== "discharged" && (
                <>
                  <div><Label>Transfer destination bed</Label><Select value={selectedBed} onValueChange={setSelectedBed}><SelectTrigger><SelectValue placeholder="Select available bed" /></SelectTrigger><SelectContent>{availableBeds.map((bed) => <SelectItem key={bed.id} value={String(bed.id)}>{bed.bed_number} · {bed.ward || "General"}</SelectItem>)}</SelectContent></Select></div>
                  <div className="flex justify-end gap-2">
                    <Button variant="outline" disabled={submitting || !selectedBed} onClick={transferBed}>Transfer Bed</Button>
                    <Button disabled={submitting} className="bg-green-700" onClick={dischargeAdmission}>Process Discharge</Button>
                  </div>
                </>
              )}
            </div>
          </DialogContent>
        </Dialog>
      )}
    </div>
  );
}
