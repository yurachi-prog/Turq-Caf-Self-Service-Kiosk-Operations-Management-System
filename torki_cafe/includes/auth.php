<?php
// ============================================================
// Turq Café — Auth Guard
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require a logged-in admin session.
 * Redirects to login page if not authenticated.
 */
function require_admin_login(string $redirect = '/torki_cafe/admin/login.php'): void
{
    if (empty($_SESSION['employee_id'])) {
        header('Location: ' . $redirect);
        exit;
    }
}

/**
 * Require specific roles.
 */
function require_role(array $roles, string $redirect = '/torki_cafe/admin/dashboard.php'): void
{
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        header('Location: ' . $redirect);
        exit;
    }
}

/**
 * Check if the current user has at least one of the given roles.
 */
function has_role(array $roles): bool
{
    return in_array($_SESSION['role'] ?? '', $roles, true);
}
