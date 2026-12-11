<?php

function isAnnouncementAdministrator(array $user): bool {
    $sessionType = (string) ($user['session_type'] ?? '');
    $role = (string) ($user['role'] ?? '');
    return ($sessionType === 'user' && $role === 'admin')
        || ($sessionType === 'admin_content' && $role === 'system_admin');
}
