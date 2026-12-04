import { describe, expect, it } from "vitest";
import { getPasswordPolicyError } from "./passwordPolicy";

describe("getPasswordPolicyError", () => {
	it("accepts passwords that satisfy the backend policy", () => {
		expect(getPasswordPolicyError("SecurePass1!abc")).toBeNull();
	});

	it("rejects passwords that miss a required category", () => {
		expect(getPasswordPolicyError("short1!")).toContain("12 characters");
		expect(getPasswordPolicyError("securepassword1!")).toContain("uppercase");
		expect(getPasswordPolicyError("SECUREPASSWORD1!")).toContain("lowercase");
		expect(getPasswordPolicyError("SecurePassword!!")).toContain("number");
		expect(getPasswordPolicyError("SecurePassword1")).toContain("special");
	});
});
