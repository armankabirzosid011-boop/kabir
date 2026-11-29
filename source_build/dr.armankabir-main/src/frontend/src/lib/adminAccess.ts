export type AdminSection =
	| "dashboard"
	| "content"
	| "staff"
	| "uploads"
	| "history"
	| "archive"
	| "roles"
	| "audit"
	| "settings";

export type AdminPrincipal = "content-admin" | "system-admin" | "other";

export function canAccessAdminSection(
	principal: AdminPrincipal,
	section: AdminSection,
): boolean {
	if (principal === "system-admin") return true;
	return (
		principal === "content-admin" &&
		(section === "dashboard" || section === "content")
	);
}

export function getAdminPrincipal(
	isContentAdmin: boolean,
	currentRole: string | null | undefined,
): AdminPrincipal {
	if (currentRole === "admin") return "system-admin";
	if (isContentAdmin && !currentRole) return "content-admin";
	return "other";
}

const adminSectionByPath: Record<string, AdminSection> = {
	"/Admin": "dashboard",
	"/Admin/Content": "content",
	"/Admin/Staff": "staff",
	"/Admin/Uploads": "uploads",
	"/Admin/History": "history",
	"/Admin/Archive": "archive",
	"/Admin/Roles": "roles",
	"/Admin/Audit": "audit",
	"/Admin/Settings": "settings",
};

const contentAdminPaths = new Set([
	"/",
	"/Dashboard",
	"/Admin",
	"/Admin/Content",
]);

export function canAccessAdminPath(
	principal: AdminPrincipal,
	pathname: string,
): boolean {
	if (principal === "content-admin") {
		return contentAdminPaths.has(pathname);
	}

	const section = adminSectionByPath[pathname];
	return !section || canAccessAdminSection(principal, section);
}
