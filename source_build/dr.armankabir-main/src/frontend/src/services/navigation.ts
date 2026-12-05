import { get, post } from "@/lib/apiClient";

export interface NavigationItem {
	key: string;
	label: string;
	route: string;
	icon: string;
}

export interface NavigationSection {
	key: string;
	label: string;
	items: NavigationItem[];
}

export interface NavigationMenu {
	sections: NavigationSection[];
}

export const navigationService = {
	myMenu: () => get<NavigationMenu>("/navigation/my-menu.php"),
	adminList: () => get<{
		sections: unknown[];
		items: unknown[];
		approved_routes: string[];
		approved_icons: string[];
		permissions: unknown[];
		audit: unknown[];
	}>("/navigation/admin-list.php"),
	create: (payload: Record<string, unknown>) =>
		post<{ id: number }>("/navigation/admin-create.php", payload),
	update: (payload: Record<string, unknown>) =>
		post<{ id: number }>("/navigation/admin-update.php", payload),
	reorder: (items: Array<{ id: number; section_id: number; sort_order: number }>) =>
		post<{ updated: number }>("/navigation/admin-reorder.php", { items }),
	status: (id: number, isActive: boolean) =>
		post<{ id: number; is_active: number }>("/navigation/admin-status.php", {
			id,
			is_active: isActive,
		}),
	restoreDefaults: () =>
		post<{ restored: boolean }>("/navigation/admin-restore-defaults.php", {}),
};
