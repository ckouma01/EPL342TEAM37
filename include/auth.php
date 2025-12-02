<?php
// include/auth.php
// Session helpers + role helpers used by all pages *except* login.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Is user logged in?
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

// Require that a user is logged in, otherwise send to login page
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: index.php');
        exit;
    }
}

// Check if user has a given role (ADMIN, DRIVER, PASSENGER, OPERATOR, ...)
function user_has_role(string $role): bool
{
    $roles = $_SESSION['roles'] ?? [];
    return in_array($role, $roles, true);
}

// Require that user has a specific role
function require_role(string $role): void
{
    require_login();

    if (!user_has_role($role)) {
        // Simple “Access denied” message; you can style this later
        echo '<!DOCTYPE html><html><body>';
        echo '<p>Access denied: missing role ' . htmlspecialchars($role) . '</p>';
        echo '<p><a href="index.php">Back to home</a></p>';
        echo '</body></html>';
        exit;
    }
}
