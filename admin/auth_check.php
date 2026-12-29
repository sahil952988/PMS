<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf'];
}

function verify_csrf(): bool
{
    $posted = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['admin_csrf'] ?? '';
    return is_string($posted) && is_string($stored) && $stored !== '' && hash_equals($stored, $posted);
}

function clear_superadmin_session(): void
{
    unset(
        $_SESSION['superadmin_id'],
        $_SESSION['superadmin_username'],
        $_SESSION['superadmin_name'],
        $_SESSION['superadmin_role']
    );
}

function clear_owner_session(): void
{
    unset(
        $_SESSION['owner_id'],
        $_SESSION['owner_username'],
        $_SESSION['owner_name'],
        $_SESSION['owner_role'],
        $_SESSION['owner_org_id'],
        $_SESSION['owner_location_id']
    );
}

function clear_admin_session(): void
{
    clear_superadmin_session();
    clear_owner_session();
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_username'],
        $_SESSION['admin_name'],
        $_SESSION['admin_role'],
        $_SESSION['admin_org_id'],
        $_SESSION['admin_location_id']
    );
}

function redirect_admin(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Ensures the nullable users.location_id column exists so owners can be
 * assigned directly to one specific location without manual SQL steps.
 */
function ensure_user_location_column(mysqli $conn): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $res = $conn->query("SHOW COLUMNS FROM users LIKE 'location_id'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN location_id INT(11) NULL DEFAULT NULL AFTER organization_id, ADD KEY users_location_idx (location_id)");
    }
}

/**
 * Ensures the requested panel role ('super_admin' or 'owner') is logged in,
 * still exists, and is active in the database.
 * Super Admin and Parking Owner use SEPARATE session keys so both can stay
 * open simultaneously in different browser tabs without overwriting each other.
 */
function require_admin(mysqli $conn, string $requiredArea): array
{
    ensure_user_location_column($conn);

    $isSuperArea = ($requiredArea === 'super_admin');
    $sessionIdKey = $isSuperArea ? 'superadmin_id' : 'owner_id';

    if (empty($_SESSION[$sessionIdKey])) {
        redirect_admin('/parking/admin/login.php');
    }

    $userId = (int)$_SESSION[$sessionIdKey];
    $stmt = $conn->prepare(
        "SELECT u.id, u.organization_id, u.location_id, u.username, u.full_name, u.email, u.role, u.status,
                o.organization_name,
                l.name AS location_name
         FROM users u
         LEFT JOIN organizations o ON u.organization_id = o.id
         LEFT JOIN locations l ON u.location_id = l.id
         WHERE u.id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user) {
        if ($isSuperArea) {
            clear_superadmin_session();
        } else {
            clear_owner_session();
        }
        redirect_admin('/parking/admin/login.php?error=invalid');
    }

    if ($user['status'] !== 'active') {
        if ($isSuperArea) {
            clear_superadmin_session();
        } else {
            clear_owner_session();
        }
        redirect_admin('/parking/admin/login.php?error=disabled');
    }

    if ($isSuperArea) {
        if ($user['role'] !== 'super_admin') {
            clear_superadmin_session();
            redirect_admin('/parking/admin/login.php?error=invalid');
        }
        $_SESSION['superadmin_username'] = $user['username'];
        $_SESSION['superadmin_name'] = $user['full_name'] ?: $user['username'];
        $_SESSION['superadmin_role'] = $user['role'];
    } else {
        if (!in_array($user['role'], ['admin', 'staff'], true)) {
            clear_owner_session();
            redirect_admin('/parking/admin/login.php?error=invalid');
        }
        $_SESSION['owner_username'] = $user['username'];
        $_SESSION['owner_name'] = $user['full_name'] ?: $user['username'];
        $_SESSION['owner_role'] = $user['role'];
        $_SESSION['owner_org_id'] = $user['organization_id'] !== null ? (int)$user['organization_id'] : null;
        $_SESSION['owner_location_id'] = $user['location_id'] !== null ? (int)$user['location_id'] : null;
    }

    return $user;
}
