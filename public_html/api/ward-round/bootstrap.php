<?php

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

function wardRoundRequireView(array $user): void
{
    if (!hasPermission($user, 'view_assigned_patients')
        && !hasPermission($user, 'view_all_patients')
        && !hasPermission($user, 'view_patients')
        && !hasPermission($user, 'create_visit')) {
        errorResponse('Ward Round viewing permission is required.', 403);
    }
}

function wardRoundRequireCreate(array $user): void
{
    if (!hasPermission($user, 'create_visit') && !hasPermission($user, 'edit_visit')) {
        errorResponse('Ward Round creation permission is required.', 403);
    }
}

function wardRoundRequireFinalize(array $user): void
{
    if (!hasPermission($user, 'finalize_clinical_notes')
        && !hasPermission($user, 'finalize_ward_round')) {
        errorResponse('Ward Round finalization permission is required.', 403);
    }
}
