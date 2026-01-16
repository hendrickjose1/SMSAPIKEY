<?php
// panel-m2m/includes/config.php

// ============================================
// CONFIGURACIÓN DEL SISTEMA
// ============================================

// 1. Configuración de la Base de Datos
define('DB_HOST', 'localhost');       // Cambia si usas hosting
define('DB_NAME', 'hent_m2m');       // Nombre de tu base de datos
define('DB_USER', 'hent_admin');            // Usuario MySQL
define('DB_PASS', '25789849');                // Contraseña MySQL

// 2. Configuración de la API M2M
define('M2M_API_KEY', '7692daad-5156-4b3c-9af8-b0e6b15dbf14');
define('M2M_BASE_URL', 'https://m2mcenter.app/apiclient/v1/');

// 3. Configuración de la aplicación
define('APP_NAME', 'Panel M2M Center');
define('APP_VERSION', '1.0.0');
define('TIMEZONE', 'America/Santiago');

// 4. Configuración de seguridad
define('MAX_LOGIN_ATTEMPTS', 5);
define('SESSION_TIMEOUT', 3600); // 1 hora en segundos

// 5. Configuración de paths y URL
define('BASE_PATH', dirname(__DIR__));
define('LOG_PATH', BASE_PATH . '/logs/');
define('ASSETS_PATH', BASE_PATH . '/assets/');

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$baseURL = "{$protocol}://{$host}";
define('BASE_URL', $baseURL);


// ============================================
// INICIALIZACIÓN
// ============================================

// Establecer zona horaria
date_default_timezone_set(TIMEZONE);

// Iniciar sesión segura
session_start([
    'cookie_lifetime' => SESSION_TIMEOUT,
    'cookie_secure' => isset($_SERVER['HTTPS']), // Solo HTTPS si está disponible
    'cookie_httponly' => true,
    'use_strict_mode' => true
]);

// Headers de seguridad básicos
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

// Manejo de errores (en desarrollo)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// FUNCIONES DE AYUDA
// ============================================

/**
 * Redireccionar a una URL
 */
function redirect($url) {
    if (!preg_match('~^(?:f|ht)tps?://~i', $url)) {
        $url = BASE_URL . '/' . ltrim($url, '/');
    }
    header("Location: " . $url);
    exit();
}

/**
 * Verificar si el usuario está logueado
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Verificar si el usuario tiene un rol específico
 */
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Obtener el rol actual del usuario
 */
function getUserRole() {
    return $_SESSION['user_role'] ?? 'guest';
}

/**
 * Generar token CSRF
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validar token CSRF
 */
function validateCSRFToken($token) {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/**
 * Sanitizar entrada de usuario
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Registrar error en archivo de log
 */
function logError($message, $file = 'error.log') {
    $logFile = LOG_PATH . $file;
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}\n";

    if (!is_dir(LOG_PATH)) {
        mkdir(LOG_PATH, 0755, true);
    }

    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * Registrar acción de usuario
 */
function logAction($action, $details = '') {
    $userId = $_SESSION['user_id'] ?? 0;
    $userName = $_SESSION['user_name'] ?? 'Sistema';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    $logFile = LOG_PATH . 'actions.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] [Usuario: {$userName} (ID: {$userId})] [IP: {$ip}] {$action}";

    if ($details) {
        $logMessage .= " - Detalles: {$details}";
    }

    $logMessage .= "\n";

    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

// ============================================
// CONEXIÓN A BASE DE DATOS (se moverá a database.php)
// ============================================

/**
 * Conectar a la base de datos
 * @return PDO|null
 */
function connectDB() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;

    } catch (PDOException $e) {
        logError("Error de conexión a BD: " . $e->getMessage());
        die("Error de conexión a la base de datos. Contacta al administrador.");
    }
}

// ============================================
// CONEXIÓN A API M2M
// ============================================

/**
 * Realizar petición a API M2M
 * @param string $endpoint
 * @param string $method GET|POST|PUT|DELETE
 * @param array $data
 * @return array|false
 */
/**
 * Realizar petición a API M2M (VERSIÓN CORREGIDA)
 */
function callM2MApi($endpoint, $method = 'GET', $data = []) {
    $url = M2M_BASE_URL . $endpoint;

    $ch = curl_init();

    $headers = [
        'X-API-Key: ' . M2M_API_KEY,
        'Accept: application/json',
        'User-Agent: M2MAdminPanel/1.0'
    ];

    if (in_array($method, ['POST', 'PUT'])) {
        $headers[] = 'Content-Type: application/json';
    }

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 100,
    ]);

    if (!empty($data) && in_array($method, ['POST', 'PUT'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($error) {
        logError("Error API M2M - Endpoint: {$endpoint} - Error: {$error}");
        return false;
    }

    $decodedResponse = json_decode($response, true);

    // Registrar la llamada (sin datos sensibles)
    logAction("LLAMADA API M2M",
        "Endpoint: {$endpoint} - Método: {$method} - HTTP: {$httpCode}");

    return [
        'status' => $httpCode,
        'data' => $decodedResponse,
        'raw' => $response
    ];
}

// ============================================
// AUTO-CARGA DE CLASES (si usamos OOP)
// ============================================

spl_autoload_register(function ($className) {
    $classFile = BASE_PATH . '/classes/' . $className . '.php';
    if (file_exists($classFile)) {
        require_once $classFile;
    }
});

// ============================================
// MENSAJES FLASH (para feedback al usuario)
// ============================================

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Display flash message if exists
 */
function displayFlash() {
    $flash = getFlash();
    if ($flash) {
        $type = $flash['type'];
        $message = $flash['message'];
        echo <<<HTML
        <div class="alert alert-{$type} alert-dismissible fade show" role="alert">
            {$message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
HTML;
    }
}
?>