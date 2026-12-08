<?php

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

const NAVIGATION_ICON_WHITELIST = [
    'layout-dashboard', 'users', 'calendar-days', 'activity', 'bed-double',
    'clipboard-list', 'file-text', 'flask-conical', 'wallet', 'credit-card',
    'receipt', 'shield-check', 'stethoscope', 'settings', 'calculator',
    'graduation-cap', 'video', 'lock', 'log-out', 'globe2', 'megaphone',
    'panel-bottom', 'upload', 'archive',
];

const NAVIGATION_APPROVED_ROUTES = [
    '/Dashboard', '/Patients', '/Appointments', '/Staff/Appointments', '/WardRound', '/BedManagement',
    '/PatientProfile', '/Visit', '/EmergencyPrescription', '/InvestigationPayment',
    '/OutstandingBalances', '/AppointmentPayment', '/ProcedurePayment',
    '/OtherPayment', '/TotalIncome', '/Staff', '/AuditLog',
    '/RegistrarDashboard', '/Settings', '/MedicalCalculators',
];

function navigationRequireAdmin(): array
{
    $user = requireAdmin();
    if (!hasPermission($user, 'manage_navigation')) {
        errorResponse('Navigation management permission is required.', 403);
    }
    return $user;
}

function navigationPermissionMatches(array $user, ?string $requiredPermission): bool
{
    $requiredPermission = trim((string) $requiredPermission);
    if ($requiredPermission === '') {
        return true;
    }

    foreach (array_filter(array_map('trim', explode('|', $requiredPermission))) as $permission) {
        if (hasPermission($user, $permission)) {
            return true;
        }
    }
    return false;
}

function navigationAudit(PDO $db, array $actor, string $action, ?int $menuId, array $old, array $new): void
{
    $stmt = $db->prepare(
        'INSERT INTO app_navigation_audit
         (actor_user_id, action, menu_id, old_values, new_values)
         VALUES (:actor, :action, :menu_id, :old_values, :new_values)'
    );
    $stmt->execute([
        ':actor' => (int) ($actor['id'] ?? 0),
        ':action' => $action,
        ':menu_id' => $menuId,
        ':old_values' => $old ? json_encode($old, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ':new_values' => $new ? json_encode($new, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
    ]);
}

