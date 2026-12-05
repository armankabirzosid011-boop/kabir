import { useAdminAuth } from "../hooks/useAdminAuth";
import { useEmailAuth } from "../hooks/useEmailAuth";
import type { StaffRole } from "../types";
import AdminDashboard from "./dashboards/AdminDashboard";
import ConsultantDashboard from "./dashboards/ConsultantDashboard";
import InternDashboard from "./dashboards/InternDashboard";
import MedicalOfficerDashboard from "./dashboards/MedicalOfficerDashboard";
import NurseDashboard from "./dashboards/NurseDashboard";
import StaffDashboard from "./dashboards/StaffDashboard";
import ContentAdminDashboard from "./dashboards/ContentAdminDashboard";
import { useDashboardSummary } from "../hooks/useDashboardSummary";
import { Card, CardContent } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import type { ReactNode } from "react";

/**
 * Role router — reads the current user's role and renders the appropriate dashboard.
 * Admin (via useAdminAuth) → AdminDashboard
 * Consultant / doctor    → ConsultantDashboard
 * Medical Officer        → MedicalOfficerDashboard
 * Intern Doctor          → InternDashboard
 * Nurse                  → NurseDashboard
 * Staff / Reception      → StaffDashboard
 */
export default function Dashboard() {
  const { currentDoctor } = useEmailAuth();
  const { isAdmin: isContentAdmin } = useAdminAuth();
  const summary = useDashboardSummary();

  if (currentDoctor?.role === "admin") return <AdminDashboard />;
  if (isContentAdmin) return <ContentAdminDashboard />;

  if (!currentDoctor) {
    return (
      <div className="p-6 text-center text-sm text-muted-foreground" role="alert">
        This account does not have access to a staff dashboard.
      </div>
    );
  }
  const role = currentDoctor.role as StaffRole;

  const DashboardSummaryStrip = () => {
    if (summary.isLoading) {
      return (
        <div className="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
          {[1, 2, 3, 4].map((item) => (
            <Skeleton key={item} className="h-20 rounded-lg" />
          ))}
        </div>
      );
    }
    if (summary.isError || !summary.data) {
      return (
        <Card className="mb-4 border-destructive/30">
          <CardContent className="p-4 text-sm text-destructive">
            Dashboard summary unavailable. The role dashboard is not being granted extra access.
          </CardContent>
        </Card>
      );
    }
    const counts = summary.data.counts;
    return (
      <div className="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        {[
          ["Patients", counts.authorized_patients],
          ["Today's appointments", counts.appointments_today],
          ["Active admissions", counts.admissions_active],
          ["Available beds", counts.beds_available],
          ["Pending prescriptions", counts.pending_prescriptions],
          ["New investigation results", counts.new_investigation_results],
          ["Unpaid payments", counts.unpaid_payments],
        ].filter(([, value]) => Number(value) >= 0).map(([label, value]) => (
          <Card key={String(label)} className="rounded-lg">
            <CardContent className="p-4">
              <p className="text-xs text-muted-foreground">{label}</p>
              <p className="mt-1 text-2xl font-semibold">{String(value)}</p>
            </CardContent>
          </Card>
        ))}
      </div>
    );
  };

  let roleDashboard: ReactNode;
  const designationLabels: Partial<Record<StaffRole, string>> = {
    doctor: "Doctor",
    consultant_doctor: "Consultant Doctor",
    assistant_professor: "Assistant Professor",
    associate_professor: "Associate Professor",
    professor: "Professor",
    assistant_registrar: "Assistant Registrar",
    registrar: "Registrar",
  };
  switch (role) {
    case "consultant_doctor":
    case "doctor":
    case "assistant_professor":
    case "associate_professor":
    case "professor":
    case "assistant_registrar":
    case "registrar":
      roleDashboard = <ConsultantDashboard roleTitle={designationLabels[role] ?? "Doctor"} />;
      break;
    case "medical_officer":
      roleDashboard = <MedicalOfficerDashboard />;
      break;
    case "intern_doctor":
      roleDashboard = <InternDashboard />;
      break;
    case "nurse":
      roleDashboard = <NurseDashboard />;
      break;
    case "staff":
    case "reception":
      roleDashboard = <StaffDashboard />;
      break;
    case "admin":
      roleDashboard = <AdminDashboard />;
      break;
    default:
      roleDashboard = (
        <div className="p-6 text-center text-sm text-muted-foreground" role="alert">
          No dashboard is configured for this account role.
        </div>
      );
  }
  return (
    <div>
      {role !== "admin" && !isContentAdmin && <DashboardSummaryStrip />}
      {roleDashboard}
    </div>
  );
}
