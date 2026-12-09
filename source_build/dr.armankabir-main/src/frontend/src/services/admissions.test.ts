import { beforeEach, describe, expect, it, vi } from "vitest";

const mocks = vi.hoisted(() => ({
  get: vi.fn(),
  post: vi.fn(),
}));

vi.mock("../lib/apiClient", () => ({
  get: mocks.get,
  post: mocks.post,
}));

import { admissionService } from "./admissions";

describe("admission workflow separation", () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it("creates an admission through the dedicated API with canonical identities", async () => {
    mocks.post.mockResolvedValue({ id: 91 });

    await admissionService.admit({
      patientId: 44,
      admissionDate: "2026-12-20",
      diagnosis: "Test diagnosis",
      responsibleDoctorProfileId: 12,
    });

    expect(mocks.post).toHaveBeenCalledWith("/admissions/create.php", {
      patientId: 44,
      ward: undefined,
      bedNumber: undefined,
      admissionDate: "2026-12-20",
      department: undefined,
      diagnosis: "Test diagnosis",
      admittingDoctorProfileId: 12,
    });
  });
});
