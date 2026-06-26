<?php
require_once __DIR__ . '/routes.php';

function require_login() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) {
        redirect_to_route('login');
    }
}

function require_role(string $role) {
    require_login();
    if ($_SESSION['role'] !== $role) {
        redirect_role_home($_SESSION['role'] ?? null);
    }
}

function me(): array {
    $role = $_SESSION['role'] ?? '';
    $roleId = $_SESSION['role_id'] ?? null;

    if (
        !$roleId
        && !empty($_SESSION['user_id'])
        && in_array($role, ['owner', 'vet'], true)
    ) {
        $roleId = (int) $_SESSION['user_id'];
        $_SESSION['role_id'] = $roleId;
    }

    return [
        'user_id' => $_SESSION['user_id']  ?? null,
        'name'    => $_SESSION['name']     ?? '',
        'role'    => $role,
        'role_id' => $roleId,
    ];
}
