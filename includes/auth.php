<?php
/**
 * Authentication & authorisation helpers.
 */

const ROLE_DONOR = 1;
const ROLE_FUNDRAISER = 2;
const ROLE_ADMIN = 3;

/** The signed-in user (with role name), or null. Cached per request. */
function current_user(bool $refresh = false): ?array
{
    static $user = false;
    if ($refresh) {
        $user = false;
    }
    if ($user !== false) {
        return $user;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $user = null;
    }
    $user = fetch_one(
        'SELECT u.*, r.roleName FROM user_info u JOIN roles r ON r.roleID = u.roleID WHERE u.id = ?',
        [$id]
    );
    if (!$user) {
        unset($_SESSION['user_id']);
        $user = null;
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return (int) (current_user()['roleID'] ?? 0) === ROLE_ADMIN;
}

function can_fundraise(): bool
{
    return in_array((int) (current_user()['roleID'] ?? 0), [ROLE_FUNDRAISER, ROLE_ADMIN], true);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    current_user(true);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Send guests to the login page, remembering where they were going. */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Please sign in to continue.');
        redirect('login.php', ['next' => current_url()]);
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ((int) $user['roleID'] !== ROLE_ADMIN) {
        http_response_code(403);
        flash('error', 'That area is only available to administrators.');
        redirect('index.php');
    }
    return $user;
}
