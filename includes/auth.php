<?php
// panel-m2m/includes/auth.php

require_once 'config.php';

/**
 * Proteger página - requiere login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        setFlash('warning', 'Debes iniciar sesión para acceder a esta página');
        redirect('/login.php');
    }
}

/**
 * Proteger página - requiere rol específico
 */
function requireRole($requiredRole) {
    requireLogin();

    if (!hasRole($requiredRole) && getUserRole() !== 'admin') {
        setFlash('danger', 'No tienes permisos para acceder a esta sección');
        redirect('/dashboard.php');
    }
}

/**
 * Proteger página - requiere uno de los roles
 */
function requireAnyRole($allowedRoles) {
    requireLogin();

    if (!in_array(getUserRole(), $allowedRoles) && getUserRole() !== 'admin') {
        setFlash('danger', 'No tienes permisos para acceder a esta sección');
        redirect('/dashboard.php');
    }
}

/**
 * Verificar si el usuario puede realizar acción
 */
function canPerformAction($action, $resource = null) {
    $role = getUserRole();

    // Permisos por rol
    $permissions = [
        'admin' => [
            'view_users', 'create_users', 'edit_users', 'delete_users',
            'view_chips', 'edit_chips', 'activate_chips', 'deactivate_chips',
            'sync_chips', 'view_reports', 'view_logs', 'manage_settings'
        ],
        'supervisor' => [
            'view_users', 'view_chips', 'edit_chips', 'activate_chips',
            'deactivate_chips', 'sync_chips', 'view_reports'
        ],
        'operador' => [
            'view_chips', 'activate_chips', 'deactivate_chips'
        ]
    ];

    return in_array($action, $permissions[$role] ?? []);
}

/**
 * Middleware para proteger páginas
 */
function protectPage($requiredRole = null, $allowedRoles = []) {
    if ($requiredRole) {
        requireRole($requiredRole);
    } elseif (!empty($allowedRoles)) {
        requireAnyRole($allowedRoles);
    } else {
        requireLogin();
    }
}

/**
 * Inicializar sesión de usuario
 */
function initUserSession($userData) {
    $_SESSION['user_id'] = $userData['id'];
    $_SESSION['user_email'] = $userData['email'];
    $_SESSION['user_name'] = $userData['nombre'];
    $_SESSION['user_role'] = $userData['rol'];
    $_SESSION['login_time'] = time();

    // Generar token CSRF inicial
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    // Registrar login
    logAction("INICIO DE SESIÓN", "Usuario: {$userData['email']}");
}

/**
 * Destruir sesión de usuario
 */
function destroyUserSession() {
    $userId = $_SESSION['user_id'] ?? 'Desconocido';
    $userEmail = $_SESSION['user_email'] ?? 'Desconocido';

    // Registrar logout
    logAction("CIERRE DE SESIÓN", "Usuario ID: {$userId} - Email: {$userEmail}");

    // Destruir sesión
    session_unset();
    session_destroy();

    // Iniciar nueva sesión vacía
    session_start();
}
?>