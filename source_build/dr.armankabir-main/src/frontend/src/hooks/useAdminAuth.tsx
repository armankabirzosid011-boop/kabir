/**
 * Content Admin authentication — separate from users-table staff/admin auth.
 */

import { useQueryClient } from "@tanstack/react-query";
import type React from "react";
import {
	createContext,
	useCallback,
	useContext,
	useEffect,
	useMemo,
	useState,
} from "react";
import { toast } from "sonner";
import { authService } from "../services/auth";
import type { ContentAdminAccount } from "../services/auth";
import { landingService } from "../services/landing";

interface AdminAuthContextValue {
	admin: ContentAdminAccount | null;
	adminId: number | null;
	isAdmin: boolean;
	isInitializing: boolean;
	adminLogin: (username: string, password: string) => Promise<boolean>;
	adminLogout: () => Promise<void>;
}

const AdminAuthContext = createContext<AdminAuthContextValue | null>(null);

export function AdminAuthProvider({
	children,
}: {
	children: React.ReactNode;
}) {
	const queryClient = useQueryClient();
	const [admin, setAdmin] = useState<ContentAdminAccount | null>(null);
	const [isInitializing, setIsInitializing] = useState(true);

	useEffect(() => {
		let active = true;
		void authService
			.verifyAdminSession()
			.then((verifiedAdmin) => {
				if (active) setAdmin(verifiedAdmin);
			})
			.catch((error: unknown) => {
				if (active) {
					toast.error(
						error instanceof Error
							? `Could not verify the Content Admin session: ${error.message}`
							: "Could not verify the Content Admin session.",
					);
				}
			})
			.finally(() => {
				if (active) setIsInitializing(false);
			});
		return () => {
			active = false;
		};
	}, []);

	const adminLogin = useCallback(
		async (username: string, password: string): Promise<boolean> => {
			const result = await authService.adminSignIn(username, password);
			if (!result.is_admin) return false;
			try {
				await landingService.migrateLegacyContent();
			} catch (migrationError) {
				toast.error(
					migrationError instanceof Error
						? `Legacy website content migration failed: ${migrationError.message}`
						: "Legacy website content migration failed.",
				);
			}
			setAdmin(result.admin);
			await queryClient.invalidateQueries({ queryKey: ["siteConfig"] });
			return true;
		},
		[queryClient],
	);

	const adminLogout = useCallback(async () => {
		try {
			await authService.signOut();
		} finally {
			setAdmin(null);
		}
	}, []);

	const value = useMemo(
		() => ({
			admin,
			adminId: admin?.id ?? null,
			isAdmin: admin !== null,
			isInitializing,
			adminLogin,
			adminLogout,
		}),
		[admin, isInitializing, adminLogin, adminLogout],
	);

	return (
		<AdminAuthContext.Provider value={value}>
			{children}
		</AdminAuthContext.Provider>
	);
}

export function useAdminAuth(): AdminAuthContextValue {
	const context = useContext(AdminAuthContext);
	if (!context) {
		throw new Error("useAdminAuth must be used within AdminAuthProvider.");
	}
	return context;
}
