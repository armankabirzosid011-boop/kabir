import { useEffect, useState, type ReactNode } from "react";
import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Textarea } from "@/components/ui/textarea";
import { AlertCircle, CheckCircle2, Loader2, RotateCcw, Save, Settings2 } from "lucide-react";
import { toast } from "sonner";
import { useAdminAuth } from "../hooks/useAdminAuth";
import { useEmailAuth } from "../hooks/useEmailAuth";
import { settingsService } from "../services/settings";

const SETTINGS_KEY = "care_management_settings_v1";

interface ChamberSettings {
  address: string;
  visitingDays: string;
  visitingHours: string;
  consultationFee: number;
  appointmentsRequired: boolean;
  slotMinutes: number;
  dailyLimit: number;
}

interface DoctorSettings {
  id: string;
  name: string;
  specialization: string;
  phone: string;
  email: string;
  active: boolean;
  chamber: ChamberSettings;
}

interface SettingsConfig {
  practice: {
    name: string;
    phone: string;
    email: string;
    address: string;
    timeZone: string;
    opdEnabled: boolean;
    ipdEnabled: boolean;
  };
  doctors: DoctorSettings[];
  hospital: {
    name: string;
    address: string;
    departments: string;
    wardsAndBeds: string;
    sharedIndoorAccess: boolean;
    consultantPolicy: string;
  };
  patients: {
    idPrefix: string;
    sequenceDigits: number;
    registrationEnabled: boolean;
    lookupFields: string[];
    warnOnDuplicate: boolean;
    sharedIdentityAcrossOpdIpd: boolean;
    separateOpdIpdRecords: boolean;
  };
  billing: {
    currency: string;
    ipdBillingCycle: string;
    ipdAdvanceRequired: boolean;
    receiptPrefix: string;
    receiptFooter: string;
    printReceiptAfterPayment: boolean;
  };
  general: {
    language: string;
    dateFormat: string;
    emailNotifications: boolean;
    appointmentNotifications: boolean;
    admissionNotifications: boolean;
    printHeader: string;
    printPaperSize: string;
    printCopies: number;
  };
}

const makeDefaultSettings = (): SettingsConfig => ({
  practice: {
    name: "Dr. Arman Kabir Care",
    phone: "",
    email: "",
    address: "",
    timeZone: "Asia/Dhaka",
    opdEnabled: true,
    ipdEnabled: true,
  },
  doctors: [
    {
      id: "arman-kabir",
      name: "Dr. Arman Kabir",
      specialization: "",
      phone: "",
      email: "",
      active: true,
      chamber: {
        address: "",
        visitingDays: "",
        visitingHours: "",
        consultationFee: 0,
        appointmentsRequired: true,
        slotMinutes: 15,
        dailyLimit: 30,
      },
    },
    {
      id: "samia-shikder",
      name: "Dr. Samia Shikder",
      specialization: "",
      phone: "",
      email: "",
      active: true,
      chamber: {
        address: "",
        visitingDays: "",
        visitingHours: "",
        consultationFee: 0,
        appointmentsRequired: true,
        slotMinutes: 15,
        dailyLimit: 30,
      },
    },
  ],
  hospital: {
    name: "Dr. Arman Kabir Care Hospital",
    address: "",
    departments: "",
    wardsAndBeds: "",
    sharedIndoorAccess: true,
    consultantPolicy: "primary-with-optional-co-consultant",
  },
  patients: {
    idPrefix: "AK",
    sequenceDigits: 6,
    registrationEnabled: true,
    lookupFields: ["patientId", "name", "phone"],
    warnOnDuplicate: true,
    sharedIdentityAcrossOpdIpd: true,
    separateOpdIpdRecords: true,
  },
  billing: {
    currency: "BDT",
    ipdBillingCycle: "daily",
    ipdAdvanceRequired: false,
    receiptPrefix: "AK",
    receiptFooter: "",
    printReceiptAfterPayment: false,
  },
  general: {
    language: "en",
    dateFormat: "DD/MM/YYYY",
    emailNotifications: true,
    appointmentNotifications: true,
    admissionNotifications: true,
    printHeader: "Dr. Arman Kabir Care",
    printPaperSize: "A4",
    printCopies: 1,
  },
});

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

function mergeStoredSettings(value: unknown): SettingsConfig {
  let storedValue = value;
  if (typeof storedValue === "string") {
    try {
      storedValue = JSON.parse(storedValue) as unknown;
    } catch {
      throw new Error("The saved settings are not valid JSON. No changes were made.");
    }
  }
  if (!isRecord(storedValue)) {
    throw new Error("The saved settings have an unexpected format. No changes were made.");
  }

  const defaults = makeDefaultSettings();
  const stored = storedValue;
  const storedPractice = isRecord(stored.practice) ? stored.practice : {};
  const storedHospital = isRecord(stored.hospital) ? stored.hospital : {};
  const storedPatients = isRecord(stored.patients) ? stored.patients : {};
  const storedBilling = isRecord(stored.billing) ? stored.billing : {};
  const storedGeneral = isRecord(stored.general) ? stored.general : {};
  const storedDoctors = Array.isArray(stored.doctors) ? stored.doctors : [];
  const doctors = defaults.doctors.map((doctor) => {
    const savedDoctor = storedDoctors.find(
      (candidate) => isRecord(candidate) && candidate.id === doctor.id,
    );
    const doctorRecord = isRecord(savedDoctor) ? savedDoctor : {};
    const savedChamber = isRecord(doctorRecord.chamber) ? doctorRecord.chamber : {};
    return {
      ...doctor,
      ...doctorRecord,
      id: doctor.id,
      chamber: { ...doctor.chamber, ...savedChamber },
    };
  });

  return {
    ...defaults,
    ...stored,
    practice: { ...defaults.practice, ...storedPractice },
    doctors,
    hospital: { ...defaults.hospital, ...storedHospital },
    patients: {
      ...defaults.patients,
      ...storedPatients,
      sharedIdentityAcrossOpdIpd:
        typeof storedPatients.sharedIdentityAcrossOpdIpd === "boolean"
          ? storedPatients.sharedIdentityAcrossOpdIpd
          : defaults.patients.sharedIdentityAcrossOpdIpd,
      separateOpdIpdRecords:
        typeof storedPatients.separateOpdIpdRecords === "boolean"
          ? storedPatients.separateOpdIpdRecords
          : defaults.patients.separateOpdIpdRecords,
    },
    billing: { ...defaults.billing, ...storedBilling },
    general: { ...defaults.general, ...storedGeneral },
  } as SettingsConfig;
}

function Field({
  label,
  value,
  onChange,
  type = "text",
  min,
  max,
  step,
  placeholder,
  disabled = false,
}: {
  label: string;
  value: string | number;
  onChange: (value: string) => void;
  type?: string;
  min?: number;
  max?: number;
  step?: number;
  placeholder?: string;
  disabled?: boolean;
}) {
  return (
    <div className="space-y-2">
      <Label>{label}</Label>
      <Input
        type={type}
        value={value}
        min={min}
        max={max}
        step={step}
        placeholder={placeholder}
        disabled={disabled}
        onChange={(event) => onChange(event.target.value)}
      />
    </div>
  );
}

function TextAreaField({
  label,
  value,
  onChange,
  placeholder,
}: {
  label: string;
  value: string;
  onChange: (value: string) => void;
  placeholder?: string;
}) {
  return (
    <div className="space-y-2">
      <Label>{label}</Label>
      <Textarea
        value={value}
        placeholder={placeholder}
        onChange={(event) => onChange(event.target.value)}
      />
    </div>
  );
}

function ToggleField({
  label,
  description,
  checked,
  onCheckedChange,
  disabled = false,
}: {
  label: string;
  description?: string;
  checked: boolean;
  onCheckedChange?: (checked: boolean) => void;
  disabled?: boolean;
}) {
  return (
    <div className="flex items-center justify-between gap-4 rounded-lg border p-3">
      <div>
        <p className="text-sm font-medium">{label}</p>
        {description && <p className="text-xs text-muted-foreground">{description}</p>}
      </div>
      <Switch
        checked={checked}
        disabled={disabled || !onCheckedChange}
        onCheckedChange={onCheckedChange}
        aria-label={label}
      />
    </div>
  );
}

function SelectField({
  label,
  value,
  onChange,
  options,
}: {
  label: string;
  value: string;
  onChange: (value: string) => void;
  options: Array<{ value: string; label: string }>;
}) {
  return (
    <div className="space-y-2">
      <Label>{label}</Label>
      <select
        className="border-input bg-background ring-offset-background focus-visible:ring-ring flex h-9 w-full rounded-md border px-3 py-1 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
        value={value}
        onChange={(event) => onChange(event.target.value)}
      >
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
    </div>
  );
}

function SectionCard({
  title,
  description,
  children,
}: {
  title: string;
  description?: string;
  children: ReactNode;
}) {
  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-lg">{title}</CardTitle>
        {description && <CardDescription>{description}</CardDescription>}
      </CardHeader>
      <CardContent className="space-y-5">{children}</CardContent>
    </Card>
  );
}

const ROLE_DESCRIPTIONS = [
  ["Admin", "Full system administration and settings management."],
  ["Doctor", "Clinical access according to the assigned doctor role."],
  ["Registrar", "Registration and inpatient workflows according to registrar policy."],
  ["Nurse", "Nursing, medication, and assigned patient workflows."],
  ["Reception", "Reception and appointment workflows according to the existing role policy."],
  ["Staff", "Access remains limited by the existing staff permission set."],
];

function validateSettings(settings: SettingsConfig): string | null {
  if (!settings.practice.name.trim()) return "Practice name is required.";
  if (!settings.practice.timeZone.trim()) return "Select a practice time zone.";
  if (settings.practice.ipdEnabled && !settings.hospital.name.trim()) {
    return "Hospital name is required while IPD is enabled.";
  }
  if (!settings.patients.idPrefix.trim()) return "Patient ID prefix is required.";
  if (
    !Number.isInteger(settings.patients.sequenceDigits) ||
    settings.patients.sequenceDigits < 1 ||
    settings.patients.sequenceDigits > 12
  ) {
    return "Patient ID sequence length must be between 1 and 12 digits.";
  }
  if (settings.general.printCopies < 1 || settings.general.printCopies > 10) {
    return "Print copies must be between 1 and 10.";
  }
  for (const doctor of settings.doctors) {
    if (!doctor.name.trim()) return "Each doctor profile needs a name.";
    if (doctor.chamber.consultationFee < 0 || !Number.isFinite(doctor.chamber.consultationFee)) {
      return `Enter a valid OPD consultation fee for ${doctor.name}.`;
    }
    if (doctor.chamber.slotMinutes < 1 || doctor.chamber.dailyLimit < 1) {
      return `Appointment duration and daily limit for ${doctor.name} must be at least 1.`;
    }
    if (doctor.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(doctor.email)) {
      return `Enter a valid email address for ${doctor.name}.`;
    }
  }
  if (settings.practice.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(settings.practice.email)) {
    return "Enter a valid practice email address.";
  }
  return null;
}

export default function Settings() {
  const { isAdmin, isInitializing: adminInitializing } = useAdminAuth();
  const { currentDoctor, isInitializing: userInitializing } = useEmailAuth();
  const canManageSettings =
    isAdmin || currentDoctor?.role === "admin";
  const [config, setConfig] = useState<SettingsConfig>(makeDefaultSettings);
  const [loadedConfig, setLoadedConfig] = useState<SettingsConfig>(makeDefaultSettings);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [validationError, setValidationError] = useState<string | null>(null);
  const [loaded, setLoaded] = useState(false);

  useEffect(() => {
    let active = true;
    setLoading(true);
    settingsService
      .getAll()
      .then((items) => {
        const existing = items.find((item) => item.key === SETTINGS_KEY);
        const nextConfig = existing
          ? mergeStoredSettings(existing.value)
          : makeDefaultSettings();
        if (active) {
          setConfig(nextConfig);
          setLoadedConfig(nextConfig);
          setLoaded(true);
          setLoadError(null);
        }
      })
      .catch((error: unknown) => {
        if (active) {
          setLoadError(
            error instanceof Error ? error.message : "Could not load settings.",
          );
        }
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const updateConfig = (update: (current: SettingsConfig) => SettingsConfig) => {
    setConfig((current) => update(current));
    setValidationError(null);
  };

  const updateDoctor = (
    index: number,
    update: (doctor: DoctorSettings) => DoctorSettings,
  ) => {
    updateConfig((current) => ({
      ...current,
      doctors: current.doctors.map((doctor, doctorIndex) =>
        doctorIndex === index ? update(doctor) : doctor,
      ),
    }));
  };

  const updateChamber = (
    index: number,
    update: (chamber: ChamberSettings) => ChamberSettings,
  ) => {
    updateDoctor(index, (doctor) => ({
      ...doctor,
      chamber: update(doctor.chamber),
    }));
  };

  const saveSettings = async () => {
    const validationMessage = validateSettings(config);
    if (validationMessage) {
      setValidationError(validationMessage);
      return;
    }
    setSaving(true);
    setValidationError(null);
    try {
      await settingsService.set(SETTINGS_KEY, config, "practice");
      setLoadedConfig(config);
      setLoaded(true);
      toast.success("Settings saved.");
    } catch (error) {
      const message = error instanceof Error ? error.message : "Could not save settings.";
      setValidationError(message);
      toast.error(message);
    } finally {
      setSaving(false);
    }
  };

  const resetSettings = () => {
    setConfig(mergeStoredSettings(loadedConfig));
    setValidationError(null);
    toast.success("Unsaved changes were discarded.");
  };

  const updatePractice = (key: keyof SettingsConfig["practice"], value: string | boolean) =>
    updateConfig((current) => ({
      ...current,
      practice: { ...current.practice, [key]: value },
    }));
  const updateHospital = (key: keyof SettingsConfig["hospital"], value: string | boolean) =>
    updateConfig((current) => ({
      ...current,
      hospital: { ...current.hospital, [key]: value },
    }));

  const disabled = loading || Boolean(loadError) || !canManageSettings;

  return (
    <main className="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-6">
      <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
          <div className="flex items-center gap-2">
            <Settings2 className="h-6 w-6 text-primary" />
            <h1 className="text-2xl font-bold tracking-tight">Practice Settings</h1>
          </div>
          <p className="mt-1 text-sm text-muted-foreground">
            Configure practice, doctors, chambers, hospital, patients, and billing.
          </p>
        </div>
        <div className="flex gap-2">
          <Button variant="outline" onClick={resetSettings} disabled={loading || saving || !loaded}>
            <RotateCcw className="mr-2 h-4 w-4" />
            Reset
          </Button>
          <Button onClick={() => void saveSettings()} disabled={disabled || saving}>
            {saving ? <Loader2 className="mr-2 h-4 w-4 animate-spin" /> : <Save className="mr-2 h-4 w-4" />}
            {saving ? "Saving…" : "Save settings"}
          </Button>
        </div>
      </header>

      {loading && (
        <Alert>
          <Loader2 className="h-4 w-4 animate-spin" />
          <AlertTitle>Loading settings</AlertTitle>
          <AlertDescription>Reading current configuration from the server.</AlertDescription>
        </Alert>
      )}
      {loadError && (
        <Alert variant="destructive">
          <AlertCircle className="h-4 w-4" />
          <AlertTitle>Settings could not be loaded</AlertTitle>
          <AlertDescription>{loadError} Saving is disabled to prevent replacing unseen values.</AlertDescription>
        </Alert>
      )}
      {!loading && !loadError && !canManageSettings && (
        <Alert>
          <AlertCircle className="h-4 w-4" />
          <AlertTitle>Read-only access</AlertTitle>
          <AlertDescription>
            Only an authorized Admin or content administrator can save settings. The server enforces this access policy.
          </AlertDescription>
        </Alert>
      )}
      {validationError && (
        <Alert variant="destructive">
          <AlertCircle className="h-4 w-4" />
          <AlertTitle>Unable to save</AlertTitle>
          <AlertDescription>{validationError}</AlertDescription>
        </Alert>
      )}
      {loaded && !loadError && (
        <Alert>
          <CheckCircle2 className="h-4 w-4" />
          <AlertDescription>
            Configuration is stored in the existing settings database. Patient records and OPD/IPD workflows are not changed here.
          </AlertDescription>
        </Alert>
      )}

      <fieldset disabled={disabled} className="min-w-0 border-0 p-0">
      <Tabs defaultValue="practice" className="space-y-4">
        <TabsList className="grid h-auto w-full grid-cols-2 gap-1 sm:grid-cols-4 lg:grid-cols-8">
          <TabsTrigger value="practice">Practice</TabsTrigger>
          <TabsTrigger value="doctors">Doctors</TabsTrigger>
          <TabsTrigger value="chambers">Chambers</TabsTrigger>
          <TabsTrigger value="hospital">Indoor / Hospital</TabsTrigger>
          <TabsTrigger value="patients">Patients</TabsTrigger>
          <TabsTrigger value="billing">Billing</TabsTrigger>
          <TabsTrigger value="permissions">Users &amp; permissions</TabsTrigger>
          <TabsTrigger value="general">General</TabsTrigger>
        </TabsList>

        <TabsContent value="practice">
          <SectionCard title="Practice settings" description="Core contact and service availability for this practice.">
            <div className="grid gap-4 md:grid-cols-2">
              <Field label="Application / practice name" value={config.practice.name} disabled={disabled} onChange={(value) => updatePractice("name", value)} />
              <Field label="Practice phone" type="tel" value={config.practice.phone} disabled={disabled} onChange={(value) => updatePractice("phone", value)} />
              <Field label="Practice email" type="email" value={config.practice.email} disabled={disabled} onChange={(value) => updatePractice("email", value)} />
              <Field label="Time zone" value={config.practice.timeZone} disabled={disabled} placeholder="Asia/Dhaka" onChange={(value) => updatePractice("timeZone", value)} />
            </div>
            <TextAreaField label="Practice address" value={config.practice.address} onChange={(value) => updatePractice("address", value)} />
            <div className="grid gap-3 md:grid-cols-2">
              <ToggleField label="Outpatient (OPD) enabled" checked={config.practice.opdEnabled} onCheckedChange={(checked) => updatePractice("opdEnabled", checked)} disabled={disabled} />
              <ToggleField label="Inpatient (IPD) enabled" checked={config.practice.ipdEnabled} onCheckedChange={(checked) => updatePractice("ipdEnabled", checked)} disabled={disabled} />
            </div>
          </SectionCard>
        </TabsContent>

        <TabsContent value="doctors">
          <div className="grid gap-4 xl:grid-cols-2">
            {config.doctors.map((doctor, index) => (
              <SectionCard key={doctor.id} title={doctor.name} description="Doctor profile and active status. Each profile is independent.">
                <Field label="Doctor name" value={doctor.name} disabled={disabled} onChange={(value) => updateDoctor(index, (current) => ({ ...current, name: value }))} />
                <div className="grid gap-4 sm:grid-cols-2">
                  <Field label="Specialization" value={doctor.specialization} disabled={disabled} onChange={(value) => updateDoctor(index, (current) => ({ ...current, specialization: value }))} />
                  <Field label="Contact phone" type="tel" value={doctor.phone} disabled={disabled} onChange={(value) => updateDoctor(index, (current) => ({ ...current, phone: value }))} />
                  <Field label="Contact email" type="email" value={doctor.email} disabled={disabled} onChange={(value) => updateDoctor(index, (current) => ({ ...current, email: value }))} />
                </div>
                <ToggleField label="Doctor active" checked={doctor.active} onCheckedChange={(checked) => updateDoctor(index, (current) => ({ ...current, active: checked }))} disabled={disabled} />
              </SectionCard>
            ))}
          </div>
        </TabsContent>

        <TabsContent value="chambers">
          <div className="grid gap-4 xl:grid-cols-2">
            {config.doctors.map((doctor, index) => (
              <SectionCard key={doctor.id} title={`${doctor.name} — chamber`} description="Separate OPD location, schedule, fee, and appointment limits.">
                <TextAreaField label="Chamber address" value={doctor.chamber.address} onChange={(value) => updateChamber(index, (chamber) => ({ ...chamber, address: value }))} />
                <div className="grid gap-4 sm:grid-cols-2">
                  <Field label="Visiting days" value={doctor.chamber.visitingDays} disabled={disabled} placeholder="e.g. Sunday, Tuesday, Thursday" onChange={(value) => updateChamber(index, (chamber) => ({ ...chamber, visitingDays: value }))} />
                  <Field label="Visiting hours" value={doctor.chamber.visitingHours} disabled={disabled} placeholder="e.g. 5:00 PM – 9:00 PM" onChange={(value) => updateChamber(index, (chamber) => ({ ...chamber, visitingHours: value }))} />
                  <Field label="Consultation fee (BDT)" type="number" min={0} step={1} value={doctor.chamber.consultationFee} disabled={disabled} onChange={(value) => updateChamber(index, (chamber) => ({ ...chamber, consultationFee: Number(value) }))} />
                  <Field label="Appointment slot (minutes)" type="number" min={1} step={1} value={doctor.chamber.slotMinutes} disabled={disabled} onChange={(value) => updateChamber(index, (chamber) => ({ ...chamber, slotMinutes: Number(value) }))} />
                  <Field label="Daily appointment limit" type="number" min={1} step={1} value={doctor.chamber.dailyLimit} disabled={disabled} onChange={(value) => updateChamber(index, (chamber) => ({ ...chamber, dailyLimit: Number(value) }))} />
                </div>
                <ToggleField label="Appointment required" description="Appointments remain in this doctor's separate OPD list." checked={doctor.chamber.appointmentsRequired} onCheckedChange={(checked) => updateChamber(index, (chamber) => ({ ...chamber, appointmentsRequired: checked }))} disabled={disabled} />
              </SectionCard>
            ))}
          </div>
        </TabsContent>

        <TabsContent value="hospital">
          <SectionCard title="Indoor / hospital settings" description="Shared inpatient configuration for both authorized primary doctors.">
            <div className="grid gap-4 md:grid-cols-2">
              <Field label="Hospital name" value={config.hospital.name} disabled={disabled} onChange={(value) => updateHospital("name", value)} />
              <TextAreaField label="Hospital address" value={config.hospital.address} onChange={(value) => updateHospital("address", value)} />
            </div>
            <TextAreaField label="Departments" value={config.hospital.departments} placeholder="Enter departments separated by commas" onChange={(value) => updateHospital("departments", value)} />
            <TextAreaField label="Wards and bed capacity" value={config.hospital.wardsAndBeds} placeholder="One ward per line, for example: General Ward — 24 beds" onChange={(value) => updateHospital("wardsAndBeds", value)} />
            <ToggleField label="Shared indoor access for both primary doctors" description="Shared inpatient configuration; chamber OPD lists and appointments remain separate." checked={true} disabled />
            <SelectField
              label="Consultant assignment policy"
              value={config.hospital.consultantPolicy}
              onChange={(value) => updateHospital("consultantPolicy", value)}
              options={[
                { value: "primary-with-optional-co-consultant", label: "One primary consultant; optional co-consultant" },
                { value: "primary-required", label: "Primary consultant required; no co-consultant by default" },
              ]}
            />
          </SectionCard>
        </TabsContent>

        <TabsContent value="patients">
          <SectionCard title="Patient settings" description="Shared identity with distinct OPD and IPD records.">
            <div className="grid gap-4 md:grid-cols-2">
              <Field label="Patient ID prefix" value={config.patients.idPrefix} disabled={disabled} onChange={(value) => updateConfig((current) => ({ ...current, patients: { ...current.patients, idPrefix: value } }))} />
              <Field label="ID sequence digits" type="number" min={1} max={12} value={config.patients.sequenceDigits} disabled={disabled} onChange={(value) => updateConfig((current) => ({ ...current, patients: { ...current.patients, sequenceDigits: Number(value) } }))} />
            </div>
            <TextAreaField
              label="Patient lookup preferences"
              value={config.patients.lookupFields.join(", ")}
              placeholder="Patient ID, name, phone"
              onChange={(value) => updateConfig((current) => ({
                ...current,
                patients: {
                  ...current.patients,
                  lookupFields: value.split(",").map((field) => field.trim()).filter(Boolean),
                },
              }))}
            />
            <div className="grid gap-3 md:grid-cols-2">
              <ToggleField label="Patient registration enabled" checked={config.patients.registrationEnabled} onCheckedChange={(checked) => updateConfig((current) => ({ ...current, patients: { ...current.patients, registrationEnabled: checked } }))} disabled={disabled} />
              <ToggleField label="Warn on possible duplicate patient" checked={config.patients.warnOnDuplicate} onCheckedChange={(checked) => updateConfig((current) => ({ ...current, patients: { ...current.patients, warnOnDuplicate: checked } }))} disabled={disabled} />
            </div>
            <Alert>
              <AlertCircle className="h-4 w-4" />
              <AlertTitle>Patient identity and records are protected</AlertTitle>
              <AlertDescription>
                Both doctors use the same patient identity database. OPD visits and appointments stay separate from IPD admissions; these fixed safeguards cannot be disabled here.
              </AlertDescription>
            </Alert>
          </SectionCard>
        </TabsContent>

        <TabsContent value="billing">
          <SectionCard title="Billing settings" description="OPD fees are maintained independently on each doctor's chamber profile.">
            <div className="grid gap-4 md:grid-cols-2">
              <div className="space-y-2">
                <Label>Currency</Label>
                <div className="flex h-9 items-center rounded-md border bg-muted px-3 text-sm">BDT — Bangladeshi Taka</div>
              </div>
              <SelectField
                label="IPD billing cycle"
                value={config.billing.ipdBillingCycle}
                onChange={(value) => updateConfig((current) => ({ ...current, billing: { ...current.billing, ipdBillingCycle: value } }))}
                options={[
                  { value: "daily", label: "Daily" },
                  { value: "weekly", label: "Weekly" },
                  { value: "discharge", label: "At discharge" },
                ]}
              />
              <Field label="Receipt number prefix" value={config.billing.receiptPrefix} disabled={disabled} onChange={(value) => updateConfig((current) => ({ ...current, billing: { ...current.billing, receiptPrefix: value } }))} />
            </div>
            <div className="space-y-2">
              <p className="text-sm font-medium">Separate OPD consultation fees</p>
              <div className="grid gap-3 md:grid-cols-2">
                {config.doctors.map((doctor, index) => (
                  <Field
                    key={doctor.id}
                    label={`${doctor.name} fee (BDT)`}
                    type="number"
                    min={0}
                    step={1}
                    value={doctor.chamber.consultationFee}
                    disabled={disabled}
                    onChange={(value) => updateChamber(index, (chamber) => ({ ...chamber, consultationFee: Number(value) }))}
                  />
                ))}
              </div>
            </div>
            <ToggleField label="Require IPD advance payment" checked={config.billing.ipdAdvanceRequired} onCheckedChange={(checked) => updateConfig((current) => ({ ...current, billing: { ...current.billing, ipdAdvanceRequired: checked } }))} disabled={disabled} />
            <ToggleField label="Print receipt after payment" checked={config.billing.printReceiptAfterPayment} onCheckedChange={(checked) => updateConfig((current) => ({ ...current, billing: { ...current.billing, printReceiptAfterPayment: checked } }))} disabled={disabled} />
            <TextAreaField label="Receipt footer" value={config.billing.receiptFooter} onChange={(value) => updateConfig((current) => ({ ...current, billing: { ...current.billing, receiptFooter: value } }))} />
          </SectionCard>
        </TabsContent>

        <TabsContent value="permissions">
          <SectionCard title="User & permission settings" description="Role definitions continue to use the existing server-side and frontend permission architecture.">
            <div className="divide-y rounded-lg border">
              {ROLE_DESCRIPTIONS.map(([role, description]) => (
                <div key={role} className="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between">
                  <div>
                    <p className="font-medium">{role}</p>
                    <p className="text-sm text-muted-foreground">{description}</p>
                  </div>
                  <Badge variant="secondary">Existing role policy</Badge>
                </div>
              ))}
            </div>
            <Alert>
              <AlertCircle className="h-4 w-4" />
              <AlertDescription>
                This page does not create roles or edit permission grants. Saving settings is restricted by the existing API to Admin and admin_content sessions; the API remains authoritative.
              </AlertDescription>
            </Alert>
          </SectionCard>
        </TabsContent>

        <TabsContent value="general">
          <SectionCard title="General settings" description="Language, date display, notifications, and print defaults.">
            <div className="grid gap-4 md:grid-cols-2">
              <SelectField
                label="Language"
                value={config.general.language}
                onChange={(value) => updateConfig((current) => ({ ...current, general: { ...current.general, language: value } }))}
                options={[
                  { value: "en", label: "English" },
                  { value: "bn", label: "বাংলা (Bangla)" },
                ]}
              />
              <SelectField
                label="Date format"
                value={config.general.dateFormat}
                onChange={(value) => updateConfig((current) => ({ ...current, general: { ...current.general, dateFormat: value } }))}
                options={[
                  { value: "DD/MM/YYYY", label: "DD/MM/YYYY" },
                  { value: "MM/DD/YYYY", label: "MM/DD/YYYY" },
                  { value: "YYYY-MM-DD", label: "YYYY-MM-DD" },
                ]}
              />
              <Field label="Print header" value={config.general.printHeader} disabled={disabled} onChange={(value) => updateConfig((current) => ({ ...current, general: { ...current.general, printHeader: value } }))} />
              <SelectField
                label="Print paper size"
                value={config.general.printPaperSize}
                onChange={(value) => updateConfig((current) => ({ ...current, general: { ...current.general, printPaperSize: value } }))}
                options={[
                  { value: "A4", label: "A4" },
                  { value: "A5", label: "A5" },
                  { value: "Letter", label: "Letter" },
                ]}
              />
              <Field label="Print copies" type="number" min={1} max={10} value={config.general.printCopies} disabled={disabled} onChange={(value) => updateConfig((current) => ({ ...current, general: { ...current.general, printCopies: Number(value) } }))} />
            </div>
            <div className="grid gap-3 md:grid-cols-3">
              <ToggleField label="Email notifications" checked={config.general.emailNotifications} onCheckedChange={(checked) => updateConfig((current) => ({ ...current, general: { ...current.general, emailNotifications: checked } }))} disabled={disabled} />
              <ToggleField label="Appointment notifications" checked={config.general.appointmentNotifications} onCheckedChange={(checked) => updateConfig((current) => ({ ...current, general: { ...current.general, appointmentNotifications: checked } }))} disabled={disabled} />
              <ToggleField label="Admission notifications" checked={config.general.admissionNotifications} onCheckedChange={(checked) => updateConfig((current) => ({ ...current, general: { ...current.general, admissionNotifications: checked } }))} disabled={disabled} />
            </div>
          </SectionCard>
        </TabsContent>
      </Tabs>
      </fieldset>
      <p className="pb-4 text-center text-xs text-muted-foreground">
        © {new Date().getFullYear()} Dr. Arman Kabir Care — Healthcare Management System.
      </p>
      {adminInitializing || userInitializing ? <span className="sr-only">Checking administrator access</span> : null}
    </main>
  );
}
