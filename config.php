<?php
/**
 * config.php
 * Bootstraps session and loads all class files.
 * Include this at the top of every page that needs auth or DB access.
 */

session_start();

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Encryptor.php';
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Instructor.php';
require_once __DIR__ . '/Booking.php';
require_once __DIR__ . '/Student.php';
require_once __DIR__ . '/Payment.php';

/**
 * Simple auth guard helper - redirects if not logged in,
 * or if logged in user doesn't have the required role.
 */
function requireRole(string $role): void
{
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
        header('Location: login.php');
        exit;
    }
}
