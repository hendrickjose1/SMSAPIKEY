<?php
// panel-m2m/includes/config.example.php

// ============================================
// CONFIGURACIÓN DEL SISTEMA
// ============================================

// 1. Configuración de la Base de Datos
define('DB_HOST', 'localhost');       // Cambia si usas hosting
define('DB_NAME', 'panel_m2m');       // Nombre de tu base de datos
define('DB_USER', 'your_db_user');            // Usuario MySQL
define('DB_PASS', 'your_db_password');                // Contraseña MySQL

// 2. Configuración de la API M2M
define('M2M_API_KEY', 'your_m2m_api_key');
define('M2M_BASE_URL', 'https://m2mcenter.app/apiclient/v1/');

// 3. Configuración de la aplicación
define('APP_NAME', 'Panel M2M Center');
define('APP_VERSION', '1.0.0');
define('TIMEZONE', 'America/Santiago');

// 4. Configuración de seguridad
define('MAX_LOGIN_ATTEMPTS', 5);
define('SESSION_TIMEOUT', 3600); // 1 hora en segundos

// 5. Configuración de paths
define('BASE_PATH', dirname(__DIR__));
define('LOG_PATH', BASE_PATH . '/logs/');
define('ASSETS_PATH', BASE_PATH . '/assets/');

// ============================================
// INICIALIZACIÓN
// ============================================

// ... (El resto del archivo es el mismo que config.php)
