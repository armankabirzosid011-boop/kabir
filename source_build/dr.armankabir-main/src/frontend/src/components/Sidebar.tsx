import {
	SidebarContent,
	SidebarFooter,
	Sidebar as SidebarFrame,
	SidebarGroup,
	SidebarGroupContent,
	SidebarGroupLabel,
	SidebarHeader,
	SidebarMenu,
	SidebarMenuButton,
	SidebarMenuItem,
	SidebarTrigger,
	useSidebar,
} from "@/components/ui/sidebar";
import { useEmailAuth } from "@/hooks/useEmailAuth";
import { useRolePermissions } from "@/hooks/useRolePermissions";
import type { StaffRole } from "@/types";
import { Link, useRouterState } from "@tanstack/react-router";
import {
	Activity,
	BedDouble,
	CalendarDays,
	ClipboardList,
	CreditCard,
	FileText,
	FlaskConical,
	LayoutDashboard,
	LogOut,
	Receipt,
	Settings,
	ShieldCheck,
	Stethoscope,
	Users,
	Wallet,
	X,
} from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";

type AppRoute =
	| "/Dashboard"
	| "/Patients"
	| "/Appointments"
	| "/WardRound"
	| "/BedManagement"
	| "/PatientProfile"
	| "/EmergencyPrescription"
	| "/InvestigationPayment"
	| "/OutstandingBalances"
	| "/AppointmentPayment"
	| "/ProcedurePayment"
	| "/OtherPayment"
	| "/TotalIncome"
	| "/Staff"
	| "/Settings"
	| "/AuditLog"
	| "/RegistrarDashboard";

type NavigationItem = {
	title: string;
	to: AppRoute;
	icon: typeof LayoutDashboard;
	visible: boolean;
	activePaths?: readonly string[];
};

function roleTitle(role: StaffRole) {
	return role
		.split("_")
		.map((part) => part.charAt(0).toUpperCase() + part.slice(1))
		.join(" ");
}

function SidebarNavigation() {
	const { currentDoctor, signOut } = useEmailAuth();
	const permissions = useRolePermissions();
	const { isMobile, setOpenMobile } = useSidebar();
	const pathname = useRouterState({
		select: (state) => state.location.pathname,
	});
	const [isSigningOut, setIsSigningOut] = useState(false);
	const role = currentDoctor?.role ?? "staff";
	const isAdmin = role === "admin";
	const canManageBilling = isAdmin || permissions.canManageBilling;

	const items: NavigationItem[] = [
		{
			title: "Dashboard",
			to: "/Dashboard",
			icon: LayoutDashboard,
			visible: true,
			activePaths: ["/", "/Dashboard"],
		},
		{
			title: "Patients",
			to: "/Patients",
			icon: Users,
			visible:
				permissions.canRegisterPatients ||
				permissions.canViewAllPatients ||
				permissions.canViewAllAdmittedPatients ||
				permissions.canViewDepartmentPatients ||
				permissions.isClinical,
		},
		{
			title: "Appointments",
			to: "/Appointments",
			icon: CalendarDays,
			visible: permissions.canAccessOutpatient,
		},
		{
			title: "Ward Round",
			to: "/WardRound",
			icon: Activity,
			visible: permissions.isClinical,
		},
		{
			title: "Bed Management",
			to: "/BedManagement",
			icon: BedDouble,
			visible: permissions.canManageBeds || permissions.canEditBedAssignment,
		},
		{
			title: "Clinical Records",
			to: "/PatientProfile",
			icon: ClipboardList,
			visible:
				permissions.canEditClinical ||
				permissions.canEditClinicalNotes ||
				permissions.canViewAllPatients,
			activePaths: ["/PatientProfile", "/Visit"],
		},
		{
			title: "Prescriptions",
			to: "/EmergencyPrescription",
			icon: FileText,
			visible:
				permissions.canPrescribe ||
				permissions.canAdministerMeds ||
				permissions.canCreateDraftOnly,
			activePaths: ["/EmergencyPrescription"],
		},
		{
			title: "Investigations",
			to: "/InvestigationPayment",
			icon: FlaskConical,
			visible:
				permissions.canCreateOrder ||
				permissions.canCompleteOrder ||
				canManageBilling,
		},
		{
			title: "Payments",
			to: "/OutstandingBalances",
			icon: Wallet,
			visible: canManageBilling,
		},
		{
			title: "Appointment Payment",
			to: "/AppointmentPayment",
			icon: CreditCard,
			visible: canManageBilling,
		},
		{
			title: "Procedure Payment",
			to: "/ProcedurePayment",
			icon: Receipt,
			visible: canManageBilling,
		},
		{
			title: "Other Payments",
			to: "/OtherPayment",
			icon: Receipt,
			visible: canManageBilling,
		},
		{
			title: "Total Income",
			to: "/TotalIncome",
			icon: Wallet,
			visible: canManageBilling,
		},
		{
			title: "Staff",
			to: "/Staff",
			icon: Stethoscope,
			visible: isAdmin || role === "consultant_doctor",
		},
		{
			title: "Audit Log",
			to: "/AuditLog",
			icon: ShieldCheck,
			visible: isAdmin || permissions.canViewAuditTrail,
		},
		{
			title: "Registrar Dashboard",
			to: "/RegistrarDashboard",
			icon: Users,
			visible:
				permissions.canViewAllAdmittedPatients ||
				permissions.canViewDepartmentPatients,
		},
		{
			title: "Settings",
			to: "/Settings",
			icon: Settings,
			visible: isAdmin,
		},
	];

	const sections = [
		{
			title: "Workspace",
			items: items.slice(0, 9),
		},
		{
			title: "Administration",
			items: items.slice(9),
		},
	];

	const handleSignOut = async () => {
		setIsSigningOut(true);
		try {
			await signOut();
		} catch (error) {
			toast.error(
				error instanceof Error ? error.message : "Could not sign out.",
			);
		} finally {
			setIsSigningOut(false);
		}
	};

	return (
		<SidebarFrame collapsible="icon" variant="sidebar">
			<SidebarHeader className="flex-row items-center justify-between border-b border-sidebar-border px-3 py-3 group-data-[collapsible=icon]:justify-center">
				<div className="flex min-w-0 items-center gap-3 group-data-[collapsible=icon]:hidden">
					<div className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary text-sm font-bold text-primary-foreground">
						AK
					</div>
					<div className="min-w-0">
						<p className="truncate text-sm font-semibold">Arman Care</p>
						<p className="truncate text-xs text-muted-foreground">
							Clinical workspace
						</p>
					</div>
				</div>
				<SidebarTrigger
					className="hidden shrink-0 md:inline-flex"
					aria-label="Collapse or expand sidebar"
					title="Collapse or expand sidebar"
				/>
				<button
					type="button"
					className="inline-flex size-8 shrink-0 items-center justify-center rounded-md hover:bg-sidebar-accent md:hidden"
					aria-label="Close navigation menu"
					onClick={() => setOpenMobile(false)}
				>
					<X className="size-4" aria-hidden="true" />
				</button>
			</SidebarHeader>
			<SidebarContent className="px-2 py-2">
				{sections.map((section) => {
					const visibleItems = section.items.filter((item) => item.visible);
					if (visibleItems.length === 0) return null;

					return (
						<SidebarGroup key={section.title} className="py-1">
							<SidebarGroupLabel className="group-data-[collapsible=icon]:hidden">
								{section.title}
							</SidebarGroupLabel>
							<SidebarGroupContent>
								<SidebarMenu>
									{visibleItems.map((item) => {
										const Icon = item.icon;
										const isActive = item.activePaths
											? item.activePaths.includes(pathname)
											: pathname === item.to;

										return (
											<SidebarMenuItem key={item.title}>
												<SidebarMenuButton
													asChild
													isActive={isActive}
													tooltip={item.title}
												>
													<Link
														to={item.to}
														aria-current={isActive ? "page" : undefined}
														onClick={() => {
															if (isMobile) setOpenMobile(false);
														}}
													>
														<Icon
															className="size-4 shrink-0"
															aria-hidden="true"
														/>
														<span>{item.title}</span>
													</Link>
												</SidebarMenuButton>
											</SidebarMenuItem>
										);
									})}
								</SidebarMenu>
							</SidebarGroupContent>
						</SidebarGroup>
					);
				})}
			</SidebarContent>
			<SidebarFooter className="border-t border-sidebar-border p-3">
				<div className="mb-2 min-w-0 group-data-[collapsible=icon]:hidden">
					<p className="truncate text-sm font-medium">
						{currentDoctor?.full_name ?? "Signed in"}
					</p>
					<p className="truncate text-xs capitalize text-muted-foreground">
						{roleTitle(role)}
					</p>
				</div>
				<SidebarMenu>
					<SidebarMenuItem>
						<SidebarMenuButton
							type="button"
							disabled={isSigningOut}
							tooltip="Sign out"
							onClick={() => void handleSignOut()}
						>
							<LogOut className="size-4 shrink-0" aria-hidden="true" />
							<span>{isSigningOut ? "Signing out…" : "Sign out"}</span>
						</SidebarMenuButton>
					</SidebarMenuItem>
				</SidebarMenu>
			</SidebarFooter>
		</SidebarFrame>
	);
}

export function Sidebar() {
	return <SidebarNavigation />;
}
