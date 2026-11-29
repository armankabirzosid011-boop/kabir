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

  switch (role) {
    case "consultant_doctor":
    case "doctor":
    case "assistant_professor":
    case "associate_professor":
    case "professor":
    case "assistant_registrar":
    case "registrar":
      return <ConsultantDashboard />;
    case "medical_officer":
      return <MedicalOfficerDashboard />;
    case "intern_doctor":
      return <InternDashboard />;
    case "nurse":
      return <NurseDashboard />;
    case "staff":
    case "reception":
      return <StaffDashboard />;
    case "admin":
      return <AdminDashboard />;
    default:
      return (
        <div className="p-6 text-center text-sm text-muted-foreground" role="alert">
          No dashboard is configured for this account role.
        </div>
      );
  }
}
