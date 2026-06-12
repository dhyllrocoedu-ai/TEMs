<?php
/**
 * Role permission definitions for TEMS
 */

const ROLE_PERMISSIONS = [
    'administrator' => [
        'dashboard', 'reports', 'audit', 'users', 'roles', 'backup', 'notifications',
        'appeals', 'appeals_fine', 'clamping', 'cctv',
        // Read-only monitoring (no create/edit on operational data)
        'drivers_view', 'vehicles_view', 'violations_view', 'citations_view',
        'payments_view', 'evidence_view', 'map_view',
    ],
    'supervisor' => [
        'dashboard', 'reports', 'drivers', 'vehicles', 'violations', 'citations',
        'evidence', 'map', 'gps', 'appeals', 'appeals_fine', 'clamping',
    ],
    'traffic_enforcer' => [
        'dashboard', 'drivers', 'vehicles', 'violations', 'citations', 'evidence', 'map', 'gps', 'clamping',
    ],
    'cashier' => [
        'dashboard', 'payments', 'payment_records',
        'violations_view', 'citations_view', 'drivers_view', 'vehicles_view',
    ],
    'front_desk' => [
        'dashboard', 'front_desk',
    ],
    'citizen' => [
        'portal', 'appeals',
    ],
];

/** Roles admin can assign when creating users */
const ASSIGNABLE_ROLES = ['traffic_enforcer', 'supervisor', 'cashier', 'front_desk'];

function moduleCanAccess(string $module): bool
{
    if (hasPermission('all')) {
        return true;
    }
    return hasPermission($module) || hasPermission($module . '_view');
}

function moduleCanWrite(string $module): bool
{
    if (hasPermission('all')) {
        return false; // legacy "all" — treat as read if ever used
    }
    return hasPermission($module);
}

function requireModule(string $module): void
{
    requireLogin();
    if (!moduleCanAccess($module)) {
        flash('danger', 'You do not have permission to access this page.');
        redirect(homePathForRole($_SESSION['role'] ?? ''));
    }
}

function requireModuleWrite(string $module): void
{
    requireModule($module);
    if (!moduleCanWrite($module)) {
        flash('danger', 'Your role cannot modify this section. View-only access.');
        redirect(homePathForRole($_SESSION['role'] ?? ''));
    }
}
