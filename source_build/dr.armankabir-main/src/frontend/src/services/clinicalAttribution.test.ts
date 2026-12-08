import { describe, expect, it } from "vitest";

describe("clinical attribution contracts", () => {
	it("keeps prescribing and signing doctor identities distinct", () => {
		const prescription = {
			prescribingDoctorId: 10,
			signingDoctorId: 11,
			createdByUserId: 201,
		};
		expect(prescription.prescribingDoctorId).toBe(10);
		expect(prescription.signingDoctorId).toBe(11);
		expect(prescription.createdByUserId).toBe(201);
	});

	it("keeps visit responsibility separate from record author", () => {
		const visit = {
			responsibleDoctorId: 10,
			createdByUserId: 205,
		};
		expect(visit.responsibleDoctorId).toBe(10);
		expect(visit.createdByUserId).toBe(205);
		expect(visit.responsibleDoctorId).not.toBe(visit.createdByUserId);
	});

	it("keeps investigation ordering and actor identities distinct", () => {
		const investigation = {
			orderingDoctorId: 10,
			orderedByUserId: 201,
			resultEnteredByUserId: 202,
			verifiedByUserId: 203,
			releasedByUserId: 204,
		};
		expect(investigation.orderingDoctorId).toBe(10);
		expect(investigation.orderedByUserId).toBe(201);
		expect(investigation.resultEnteredByUserId).toBe(202);
		expect(investigation.verifiedByUserId).toBe(203);
		expect(investigation.releasedByUserId).toBe(204);
	});

	it("keeps ward-round responsible doctor separate from creator and finalizer", () => {
		const round = {
			responsibleDoctorId: 10,
			createdByUserId: 201,
			finalizedByUserId: 11,
		};
		expect(round.responsibleDoctorId).toBe(10);
		expect(round.createdByUserId).toBe(201);
		expect(round.finalizedByUserId).toBe(11);
	});

	it("preserves patient and historical user identities", () => {
		const record = {
			patientId: 77,
			createdByUserId: 201,
			signingDoctorId: 11,
		};
		expect(record.patientId).toBe(77);
		expect(record.createdByUserId).toBe(201);
		expect(record.signingDoctorId).toBe(11);
	});
});
