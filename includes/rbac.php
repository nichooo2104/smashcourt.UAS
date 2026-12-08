<?php
/**
 * Role-Based Access Control (RBAC) Dinamis dari Database
 */

function user_permissions(): array
{
    static $perms = null;
    if ($perms !== null) {
        return $perms;
    }

    $user = current_user();
    if (!$user) {
        $perms = [];
        return $perms;
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare("SELECT p.name
                           FROM role_permissions rp
                           JOIN permissions p ON p.id = rp.permission_id
                           WHERE rp.role_id = ?");
    $stmt->execute([(int)$user['role_id']]);
    $perms = $stmt->fetchAll(PDO::FETCH_COLUMN);

    return $perms;
}

function can(string $permission): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    // Super Admin selalu memiliki akses penuh sebagai pengaman sistem
    if (($user['role_slug'] ?? '') === 'super_admin') {
        return true;
    }
    return in_array($permission, user_permissions(), true);
}

function require_permission(string $permission): void
{
    require_login();
    if (!can($permission)) {
        if (is_ajax_request()) {
            json_response(['success' => false, 'message' => 'Akses ditolak (403 Forbidden). Anda tidak memiliki izin: ' . $permission], 403);
        }
        http_response_code(403);
        require ROOT_PATH . '/errors/403.php';
        exit;
    }
}

function is_super_admin(): bool
{
    $u = current_user();
    return $u !== null && ($u['role_slug'] ?? '') === 'super_admin';
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && in_array($u['role_slug'] ?? '', ['super_admin', 'admin'], true);
}

function is_kasir(): bool
{
    $u = current_user();
    return $u !== null && ($u['role_slug'] ?? '') === 'kasir';
}

function is_member(): bool
{
    $u = current_user();
    return $u !== null && ($u['role_slug'] ?? '') === 'member';
}

