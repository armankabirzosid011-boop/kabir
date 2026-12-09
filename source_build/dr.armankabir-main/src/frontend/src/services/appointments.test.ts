import { beforeEach, describe, expect, it, vi } from "vitest";

const mocks = vi.hoisted(() => ({
  get: vi.fn(),
  post: vi.fn(),
  del: vi.fn(),
}));

vi.mock("../lib/apiClient", () => ({
  get: mocks.get,
  post: mocks.post,
  del: mocks.del,
}));

import { appointmentService } from "./appointments";

describe("central appointment frontend workflow", () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it("creates a reception appointment through the central API", async () => {
    mocks.post.mockResolvedValue({
      id: 321,
      patient_id: 44,
      doctor_profile_id: 12,
      serial_number: 7,
    });
    mocks.get.mockResolvedValue({
      id: 321,
      patient_id: 44,
      doctor_profile_id: 12,
      doctor_name: "Dr. Test",
      appointment_date: "2026-12-20",
      appointment_time: "10:00",
      serial_number: 7,
      type: "regular",
      status: "scheduled",
    });

    const created = await appointmentService.create({
      patientId: 44,
      doctorProfileId: 12,
      appointmentDate: "2026-12-20",
      appointmentTime: "10:00",
      idempotencyKey: "request-key",
    });

    expect(mocks.post).toHaveBeenCalledWith("/appointments/create.php", expect.objectContaining({
      patient_id: 44,
      doctor_profile_id: 12,
      appointment_date: "2026-12-20",
      idempotency_key: "request-key",
    }));
    expect(created.serialNumber).toBe(7);
    expect(created.id).toBe(321);
  });

  it("rejects a creation response without a server ID and serial", async () => {
    mocks.post.mockResolvedValue({ id: 0, serial_number: null });

    await expect(appointmentService.create({
      patientId: 44,
      doctorProfileId: 12,
      appointmentDate: "2026-12-20",
    })).rejects.toThrow("invalid appointment ID or serial number");
    expect(mocks.get).not.toHaveBeenCalled();
  });

  it("surfaces a failed post-create read instead of returning a fake success", async () => {
    mocks.post.mockResolvedValue({ id: 321, serial_number: 7 });
    mocks.get.mockRejectedValue(new Error("Appointment read failed"));

    await expect(appointmentService.create({
      patientId: 44,
      doctorProfileId: 12,
      appointmentDate: "2026-12-20",
    })).rejects.toThrow("Appointment read failed");
  });

  it("refreshes appointment lists from the backend", async () => {
    mocks.get.mockResolvedValue({
      items: [{
        id: 321,
        patient_id: 44,
        doctor_profile_id: 12,
        doctor_name: "Dr. Test",
        appointment_date: "2026-12-20",
        appointment_time: "10:00",
        serial_number: 7,
        type: "regular",
        status: "scheduled",
      }],
    });

    const rows = await appointmentService.getByPatient(44);
    expect(mocks.get).toHaveBeenCalledWith("/appointments/list.php", { patient_id: "44" });
    expect(rows[0]?.id).toBe(321);
  });

  it("does not submit a public booking when a doctor profile ID is absent", async () => {
    await expect(appointmentService.submitPublicRequest({
      bookingType: "chamber",
      patientName: "Test Patient",
      patientPhone: "01700000000",
      appointmentDate: "2026-12-20",
    })).rejects.toThrow("canonical doctor profile ID");
  });
});
