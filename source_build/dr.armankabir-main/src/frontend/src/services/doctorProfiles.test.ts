import { describe, expect, it } from "vitest";
import { findDoctorProfileById, normalizeDoctorProfile } from "./doctorProfiles";

describe("central doctor identity contract", () => {
	it("uses doctor_id as the permanent identity while preserving profile fields", () => {
		const profile = normalizeDoctorProfile({
			id: 42,
			slug: "dr-example",
			name: "Dr. Example",
			status: "published",
		});

		expect(profile.doctor_id).toBe(42);
		expect(profile.id).toBe(42);
		expect(profile.display_name).toBe("Dr. Example");
		expect(profile.profile_status).toBe("published");
	});

	it("does not change doctor_id when display name or slug changes", () => {
		const original = normalizeDoctorProfile({
			id: 42,
			slug: "dr-example",
			name: "Dr. Example",
		});
		const renamed = normalizeDoctorProfile({
			...original,
			slug: "dr-renamed",
			name: "Dr. Renamed",
		});

		expect(renamed.doctor_id).toBe(original.doctor_id);
		expect(renamed.slug).not.toBe(original.slug);
		expect(renamed.display_name).toBe("Dr. Renamed");
	});

	it("allows a public profile without a linked account", () => {
		const profile = normalizeDoctorProfile({
			id: 7,
			slug: "public-doctor",
			name: "Public Doctor",
			user_id: null,
			status: "published",
		});

		expect(profile.doctor_id).toBe(7);
		expect(profile.user_id).toBeNull();
	});

	it("keeps duplicate names separate by doctor_id", () => {
		const first = normalizeDoctorProfile({
			id: 10,
			slug: "doctor-one",
			name: "Dr. Same Name",
		});
		const second = normalizeDoctorProfile({
			id: 11,
			slug: "doctor-two",
			name: "Dr. Same Name",
		});

		expect(first.doctor_id).not.toBe(second.doctor_id);
		expect(first.display_name).toBe(second.display_name);
		expect(findDoctorProfileById([first, second], "11")?.doctor_id).toBe(11);
		expect(findDoctorProfileById([first, second], "Dr. Same Name")).toBeNull();
	});

	it("rejects invalid doctor profile selections", () => {
		const profile = normalizeDoctorProfile({
			id: 10,
			slug: "doctor-one",
			name: "Dr. Example",
		});

		expect(findDoctorProfileById([profile], "0")).toBeNull();
		expect(findDoctorProfileById([profile], "not-a-profile-id")).toBeNull();
	});
});
