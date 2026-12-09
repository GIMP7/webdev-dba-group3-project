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

// Accept only a same-site, known storefront destination after sign-in.
function safe_local_return_path($candidate)
{
    if (!is_string($candidate) || $candidate === '' || preg_match('/[\r\n]/', $candidate)) return 'index.php';
    $parts = parse_url($candidate);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return 'index.php';
    $path = ltrim($parts['path'] ?? '', '/');
    $allowed = ['index.php','catalog.php','product.php','cart.php','wishlist.php','checkout.php','orders.php','offers.php','shop.php','profile.php'];
    if (!in_array($path, $allowed, true) || strpos($path, '..') !== false) return 'index.php';
    return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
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
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $return = strpos($uri, BASE_URL) === 0 ? substr($uri, strlen(BASE_URL)) : '';
        $_SESSION['return_to'] = safe_local_return_path($return);
        redirect('login.php?return=' . rawurlencode($_SESSION['return_to']));
    }
}

// Put at the top of any page limited to certain roles, e.g. require_role(['Seller', 'Admin']).
function require_role(array $roles)
{
    require_login();
    // The seeded Admin account doubles as the local owner/test account.
    if ($_SESSION['role'] !== 'Admin' && !in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        require __DIR__ . '/header.php';
        echo '<section class="sec access-denied"><h1>Access denied</h1><p>This page is available to a different account type.</p><a class="btn" href="' . e(BASE_URL) . 'index.php">Back to the shop</a></section>';
        require __DIR__ . '/footer.php';
        exit;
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
