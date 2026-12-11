import { useEffect, useState, type FormEvent } from "react";
import { ShieldCheck, Stethoscope, UserRound, GraduationCap, Building2 } from "lucide-react";
import { authService } from "@/services/auth";
import { post } from "@/lib/apiClient";
import { getPasswordPolicyError } from "@/lib/passwordPolicy";

type Portal = "admin" | "doctor" | "staff" | "patient" | "student";

const portals: Array<{ id: Portal; label: string; icon: typeof ShieldCheck }> = [
  { id: "admin", label: "Super Admin / Administrator", icon: ShieldCheck },
  { id: "doctor", label: "Doctor", icon: Stethoscope },
  { id: "staff", label: "Hospital Staff", icon: Building2 },
  { id: "patient", label: "Patient", icon: UserRound },
  { id: "student", label: "Student", icon: GraduationCap },
];

export default function LoginPage() {
  const [portal, setPortal] = useState<Portal>("admin");
  const [identity, setIdentity] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    const requested = new URLSearchParams(window.location.search).get("portal");
    if (requested && portals.some((item) => item.id === requested)) {
      setPortal(requested as Portal);
    }
  }, []);

  async function handleSubmit(event: FormEvent) {
    event.preventDefault();
    setError("");
    const passwordError = getPasswordPolicyError(password);
    if (passwordError) {
      setError(passwordError);
      return;
    }
    setLoading(true);
    try {
      if (portal === "patient") {
        await authService.patientSignIn(identity, password);
        window.location.href = "/PatientProfile";
        return;
      }
      if (portal === "student") {
        await post("/classroom/auth/login.php", { email: identity, password });
        window.location.href = "/Student";
        return;
      }
      if (portal === "admin") {
        const result = await authService.adminSignIn(identity, password);
        if (!result.is_admin) throw new Error("Invalid credentials.");
        window.location.href = "/Admin";
        return;
      }
      await authService.signIn(identity, password, portal);
      window.location.href = portal === "doctor" ? "/Dashboard" : "/Dashboard";
    } catch (caught) {
      setError(caught instanceof Error ? caught.message : "Login failed.");
    } finally {
      setLoading(false);
    }
  }

  const identityLabel = portal === "patient" ? "Phone number" : "Email or username";

  return (
    <main className="min-h-screen bg-slate-50 px-4 py-10">
      <div className="mx-auto max-w-5xl">
        <h1 className="text-3xl font-bold text-slate-900">Sign in</h1>
        <p className="mt-2 text-slate-600">Choose the account portal that applies to you.</p>
        <div className="mt-8 grid gap-6 md:grid-cols-[250px_1fr]">
          <nav className="grid gap-2" aria-label="Login portals">
            {portals.map(({ id, label, icon: Icon }) => (
              <button
                key={id}
                type="button"
                onClick={() => { setPortal(id); setError(""); }}
                className={`flex items-center gap-3 rounded-lg border px-4 py-3 text-left font-medium ${
                  portal === id ? "border-blue-600 bg-blue-50 text-blue-900" : "border-slate-200 bg-white"
                }`}
              >
                <Icon className="h-5 w-5" />
                {label}
              </button>
            ))}
          </nav>
          <form onSubmit={handleSubmit} className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 className="text-xl font-semibold">{portals.find((item) => item.id === portal)?.label} login</h2>
            <div className="mt-5 space-y-4">
              <label className="block text-sm font-medium">
                {identityLabel}
                <input
                  className="mt-1 h-11 w-full rounded-md border border-slate-300 px-3"
                  value={identity}
                  onChange={(event) => setIdentity(event.target.value)}
                  autoComplete={portal === "admin" ? "username" : "email"}
                  required
                />
              </label>
              <label className="block text-sm font-medium">
                Password
                <input
                  className="mt-1 h-11 w-full rounded-md border border-slate-300 px-3"
                  type="password"
                  value={password}
                  onChange={(event) => setPassword(event.target.value)}
                  autoComplete="current-password"
                  required
                />
              </label>
              {error && <p role="alert" className="text-sm text-red-700">{error}</p>}
              <button
                type="submit"
                disabled={loading}
                className="h-11 w-full rounded-md bg-blue-700 px-4 font-semibold text-white disabled:opacity-60"
              >
                {loading ? "Signing in..." : "Sign in"}
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  );
}
