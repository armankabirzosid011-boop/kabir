import { describe, expect, it } from "vitest";
import { getPasswordPolicyError } from "./passwordPolicy";

describe("getPasswordPolicyError", () => {
	it("accepts any non-empty password", () => {
		expect(getPasswordPolicyError("x")).toBeNull();
		expect(getPasswordPolicyError("SecurePass1!abc")).toBeNull();
	});

	it("rejects an empty password", () => {
		expect(getPasswordPolicyError("")).toContain("required");
	});
});
