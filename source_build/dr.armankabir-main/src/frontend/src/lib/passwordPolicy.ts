export function getPasswordPolicyError(password: string): string | null {
	return password.length === 0 ? "Password is required." : null;
}
