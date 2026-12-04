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
import { useAdminAuth } from "@/hooks/useAdminAuth";
import { useEmailAuth } from "@/hooks/useEmailAuth";
import { useRolePermissions } from "@/hooks/useRolePermissions";
import { type AdminSection, canAccessAdminSection } from "@/lib/adminAccess";
import type { StaffRole } from "@/types";
import { Link, useRouterState } from "@tanstack/react-router";
import {
	Activity,
	Archive,
	BedDouble,
	Calculator,
	CalendarDays,
	ClipboardList,
	CreditCard,
	FileText,
	FlaskConical,
	Globe2,
	LayoutDashboard,
	LockKeyhole,
	LogOut,
	Megaphone,
	PanelBottom,
	GraduationCap,
	Receipt,
	Settings,
	ShieldCheck,
	Stethoscope,
	Upload,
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
	| "/MedicalCalculators"
	| "/AuditLog"
	| "/RegistrarDashboard"
	| "/Admin"
	| "/Admin/Content"
	| "/Admin/Announcements"
	| "/Admin/Footer"
	| "/Admin/Classroom"
	| "/Admin/CV"
	| "/Admin/Administration"
	| "/Admin/DoctorProfiles"
	| "/Admin/Staff"
	| "/Admin/Uploads"
	| "/Admin/History"
	| "/Admin/Archive"
	| "/Admin/Roles"
	| "/Admin/Audit"
	| "/Admin/Settings";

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
		{
			title: "Medical Calculators",
			to: "/MedicalCalculators",
			icon: Calculator,
			visible: true,
		},
	];

	const sections = [
		{
			title: "Workspace",
			items: items.slice(0, 9),
		},
		{
			title: "Health Tools",
			items: items.filter((item) => item.to === "/MedicalCalculators"),
		},
		{
			title: "Administration",
			items: items.slice(9).filter((item) => item.to !== "/MedicalCalculators"),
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

type AdminNavigationItem =
	| {
			section: AdminSection;
			title: string;
			to: AppRoute;
			icon: typeof LayoutDashboard;
	  }
	| { section: "logout"; title: string; icon: typeof LayoutDashboard };

const ADMIN_NAVIGATION: AdminNavigationItem[] = [
	{
		section: "dashboard",
		title: "Dashboard",
		to: "/Admin",
		icon: LayoutDashboard,
	},
	{
		section: "content",
		title: "Website Content Management",
		to: "/Admin/Content",
		icon: Globe2,
	},
	{
		section: "announcements",
		title: "Announcement Management",
		to: "/Admin/Announcements",
		icon: Megaphone,
	},
	{
		section: "footer",
		title: "Footer Management",
		to: "/Admin/Footer",
		icon: PanelBottom,
	},
	{
		section: "classroom",
		title: "Classroom Management",
		to: "/Admin/Classroom",
		icon: GraduationCap,
	},
	{
		section: "cv",
		title: "CV Management",
		to: "/Admin/CV",
		icon: FileText,
	},
	{
		section: "doctorProfiles",
		title: "Doctor Profiles",
		to: "/Admin/DoctorProfiles",
		icon: Stethoscope,
	},
	{
		section: "staff",
		title: "Staff Authentication & Management",
		to: "/Admin/Staff",
		icon: Users,
	},
	{
		section: "uploads",
		title: "File Upload Management",
		to: "/Admin/Uploads",
		icon: Upload,
	},
	{
		section: "history",
		title: "Patient History Sheet Management",
		to: "/Admin/History",
		icon: ClipboardList,
	},
	{
		section: "archive",
		title: "Delete & Archive Management",
		to: "/Admin/Archive",
		icon: Archive,
	},
	{
		section: "roles",
		title: "Roles & Permissions",
		to: "/Admin/Roles",
		icon: LockKeyhole,
	},
	{
		section: "administration",
		title: "Administrators",
		to: "/Admin/Administration",
		icon: ShieldCheck,
	},
	{
		section: "audit",
		title: "Audit Logs",
		to: "/Admin/Audit",
		icon: Activity,
	},
	{
		section: "settings",
		title: "System Settings",
		to: "/Admin/Settings",
		icon: Settings,
	},
	{ section: "logout", title: "Logout", icon: LogOut },
];

function AdminSidebarNavigation() {
	const { currentDoctor, signOut } = useEmailAuth();
	const { admin, isAdmin: isContentAdmin, adminLogout } = useAdminAuth();
	const { isMobile, setOpenMobile } = useSidebar();
	const pathname = useRouterState({
		select: (state) => state.location.pathname,
	});
	const [isSigningOut, setIsSigningOut] = useState(false);
	const principal =
		currentDoctor?.role === "admin" ? "system-admin" : "content-admin";
	const displayName =
		currentDoctor?.role === "admin"
			? currentDoctor.full_name
			: (admin?.display_name ?? admin?.username ?? "Content Admin");

	const handleSignOut = async () => {
		setIsSigningOut(true);
		try {
			if (principal === "system-admin") {
				await signOut();
			} else if (isContentAdmin) {
				await adminLogout();
			}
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
							Admin Control Panel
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
				<SidebarGroup className="py-1">
					<SidebarGroupLabel className="group-data-[collapsible=icon]:hidden">
						{principal === "system-admin" ? "System Administration" : "Website"}
					</SidebarGroupLabel>
					<SidebarGroupContent>
						<SidebarMenu>
							{ADMIN_NAVIGATION.filter(
								(item) =>
									item.section === "logout" ||
									canAccessAdminSection(principal, item.section),
							).map((item) => {
								const Icon = item.icon;
								const isActive =
									item.section !== "logout" &&
									(item.to === "/Admin"
										? pathname === "/Admin" || pathname === "/Dashboard"
										: pathname === item.to);

								return (
									<SidebarMenuItem key={item.section}>
										{item.section === "logout" ? (
											<SidebarMenuButton
												type="button"
												disabled={isSigningOut}
												tooltip={item.title}
												onClick={() => void handleSignOut()}
											>
												<Icon className="size-4 shrink-0" aria-hidden="true" />
												<span>
													{isSigningOut ? "Signing out…" : item.title}
												</span>
											</SidebarMenuButton>
										) : (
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
										)}
									</SidebarMenuItem>
								);
							})}
						</SidebarMenu>
					</SidebarGroupContent>
				</SidebarGroup>
			</SidebarContent>
			<SidebarFooter className="border-t border-sidebar-border p-3">
				<div className="mb-2 min-w-0 group-data-[collapsible=icon]:hidden">
					<p className="truncate text-sm font-medium">{displayName}</p>
					<p className="truncate text-xs text-muted-foreground">
						{principal === "system-admin"
							? "Full System Admin"
							: "Content Admin"}
					</p>
				</div>
			</SidebarFooter>
		</SidebarFrame>
	);
}

export function Sidebar() {
	const { currentDoctor } = useEmailAuth();
	const { isAdmin: isContentAdmin } = useAdminAuth();
	if (currentDoctor?.role === "admin" || (!currentDoctor && isContentAdmin)) {
		return <AdminSidebarNavigation />;
	}
	return <SidebarNavigation />;
}
