<?php
/**
 * Admin & Moderator Middleware
 * Access control for admin and moderator pages
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/functions.php';

startSession();

/**
 * Check if user is admin
 */
function requireAdmin(): void {
    if (!User::isLoggedIn()) {
        setFlashMessage('error', 'Please log in to access the admin dashboard.');
        redirect(baseUrl() . '/login.php');
    }
    
    $user = User::getCurrentUser();
    
    if (!$user || !$user->isAdmin()) {
        setFlashMessage('error', 'You do not have permission to access this page.');
        redirect(baseUrl() . '/index.php');
    }
    
    // Check if maintenance mode is on (only admins can access during maintenance)
    require_once __DIR__ . '/../classes/SiteSettings.php';
    if (SiteSettings::isMaintenanceMode() && !$user->isAdmin()) {
        setFlashMessage('error', 'Site is under maintenance. Please try again later.');
        redirect(baseUrl() . '/index.php');
    }
}

/**
 * Check if user is moderator or admin
 */
function requireModerator(): void {
    if (!User::isLoggedIn()) {
        setFlashMessage('error', 'Please log in to access the moderator tools.');
        redirect(baseUrl() . '/login.php');
    }
    
    $user = User::getCurrentUser();
    
    if (!$user || !$user->isModerator()) {
        setFlashMessage('error', 'You do not have permission to access this page.');
        redirect(baseUrl() . '/index.php');
    }
}

/**
 * Check if user is staff (admin or moderator)
 */
function isStaff(): bool {
    if (!User::isLoggedIn()) {
        return false;
    }
    
    $user = User::getCurrentUser();
    return $user && $user->isStaff();
}

/**
 * Check if current user is admin
 */
function isAdmin(): bool {
    if (!User::isLoggedIn()) {
        return false;
    }
    
    $user = User::getCurrentUser();
    return $user && $user->isAdmin();
}

/**
 * Get admin dashboard URL
 */
function adminUrl(string $page = ''): string {
    return baseUrl() . '/admin/' . ($page ? $page . '.php' : '');
}

/**
 * Get moderator URL
 */
function modUrl(string $page = ''): string {
    return baseUrl() . '/mod/' . ($page ? $page . '.php' : '');
}








