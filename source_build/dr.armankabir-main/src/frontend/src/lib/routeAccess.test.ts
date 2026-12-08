import { describe, expect, it } from "vitest";
import {
	getLoginDestination,
	isInternalProtectedRoute,
	isPublicLandingRoute,
	isPublicWebsiteRoute,
} from "./routeAccess";

describe("public and protected route boundaries", () => {
	it("keeps the homepage and public booking route public", () => {
		expect(isPublicWebsiteRoute("/")).toBe(true);
		expect(isPublicLandingRoute("/")).toBe(true);
		expect(isPublicWebsiteRoute("/Appointments")).toBe(true);
		expect(isPublicLandingRoute("/Appointments")).toBe(true);
	});

	it("keeps classroom, calculators and doctor profiles public", () => {
		expect(isPublicWebsiteRoute("/classroom")).toBe(true);
		expect(isPublicWebsiteRoute("/MedicalCalculators")).toBe(true);
		expect(isPublicWebsiteRoute("/doctors/dr-armankabir")).toBe(true);
	});

	it("marks internal appointment management as protected", () => {
		expect(isInternalProtectedRoute("/Staff/Appointments")).toBe(true);
		expect(isInternalProtectedRoute("/Appointments")).toBe(false);
	});

	it("preserves role-specific login destinations", () => {
		expect(
			getLoginDestination({
				role: "admin",
				isPatient: false,
				isContentAdmin: false,
				isStudent: false,
			}),
		).toBe("/Admin");
		expect(
			getLoginDestination({
				role: "staff",
				isPatient: false,
				isContentAdmin: false,
				isStudent: false,
			}),
		).toBe("/Dashboard");
		expect(
			getLoginDestination({
				role: "registrar",
				isPatient: false,
				isContentAdmin: false,
				isStudent: false,
			}),
		).toBe("/RegistrarDashboard");
		expect(
			getLoginDestination({
				role: "patient",
				isPatient: true,
				isContentAdmin: false,
				isStudent: false,
			}),
		).toBe("/PatientProfile");
		expect(
			getLoginDestination({
				role: null,
				isPatient: false,
				isContentAdmin: true,
				isStudent: false,
			}),
		).toBe("/Admin");
		expect(
			getLoginDestination({
				role: null,
				isPatient: false,
				isContentAdmin: false,
				isStudent: true,
			}),
		).toBe("/Student");
	});
});
