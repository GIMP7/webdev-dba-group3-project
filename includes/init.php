<?php
// Load this first on every page: require_once __DIR__ . '/includes/init.php';
// Starts the session, loads the database connection and shared helpers.

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,      // JavaScript cannot read the session cookie
        'samesite' => 'Lax',
    ]);
    session_start();
}

const BASE_URL = '/Halukay/';

function redirect($path)
{
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit;
}

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

// Logged-in user as ['user_id', 'full_name', 'role'], or null.
function current_user()
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'user_id'   => (int) $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'],
        'role'      => $_SESSION['role'],
    ];
}

// Put at the top of any page that needs a login.
function require_login()
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

// Put at the top of any page limited to certain roles, e.g. require_role(['Seller', 'Admin']).
function require_role(array $roles)
{
    require_login();
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have access to this page.');
    }
}

// Trimmed string from $_POST, or '' if missing or not a string (blocks array tampering).
function post_str($key)
{
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? trim($_POST[$key]) : '';
}

// CSRF protection: every POST form includes csrf_field(); every handler checks csrf_valid().
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid()
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
