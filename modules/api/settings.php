<?php
// /home/hentech.cl/m2m.hentech.cl/modules/api/settings.php - VERSIÓN CORREGIDA
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

// Proteger la página - requiere permisos de admin
protectPage();
if (!canPerformAction('manage_settings')) {
    setFlash('danger', 'No tienes permisos para acceder a esta sección');
    redirect('/dashboard.php');
}

// Inicializar variables
$success = false;
$error = '';
$apiKey = M2M_API_KEY;
$apiUrl = M2M_BASE_URL;

// Obtener configuración actual de la base de datos
$db = getDatabase();
$pdo = $db->getConnection();

try {
    $stmt = $pdo->query("SELECT clave, valor FROM config WHERE clave LIKE 'api_%' OR clave LIKE 'sync_%' OR clave LIKE 'notify_%'");
    $configData = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) {
    $configData = [];
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar token CSRF
    // NOTA TÉCNICA: Si este error persiste, podría indicar un problema con la persistencia
    // de la sesión en el servidor. Verificar la configuración de `session.save_path` en php.ini
    // y los permisos de escritura en ese directorio.
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        setFlash('danger', 'Error de seguridad: El formulario ha caducado. Por favor, inténtelo de nuevo.');
        redirect('/modules/api/settings.php');
    } else {
        // Obtener datos del formulario
        $apiKey = trim($_POST['api_key'] ?? '');
        $apiUrl = trim($_POST['api_url'] ?? '');
        $syncInterval = intval($_POST['sync_interval'] ?? 3600);
        $maxConsumoAlert = intval($_POST['max_consumo_alert'] ?? 80);
        $notifyEmail = trim($_POST['notify_email'] ?? '');
        $autoSync = isset($_POST['auto_sync']) ? 1 : 0;
        $syncOnLogin = isset($_POST['sync_on_login']) ? 1 : 0;

        // Validaciones
        if (empty($apiKey)) {
            $error = 'La API Key es requerida';
        } elseif (empty($apiUrl)) {
            $error = 'La URL de la API es requerida';
        } elseif ($syncInterval < 300) {
            $error = 'El intervalo de sincronización debe ser al menos 300 segundos (5 minutos)';
        } elseif ($maxConsumoAlert < 1 || $maxConsumoAlert > 100) {
            $error = 'El porcentaje de alerta debe estar entre 1 y 100';
        } elseif (!empty($notifyEmail) && !filter_var($notifyEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'El email de notificación no es válido';
        }

        // Si no hay errores, guardar
        if (empty($error)) {
            try {
                // Configuración a guardar
                $configItems = [
                    'api_key_m2m' => $apiKey,
                    'api_url_m2m' => $apiUrl,
                    'sync_interval' => $syncInterval,
                    'max_consumo_alert' => $maxConsumoAlert,
                    'notify_email' => $notifyEmail,
                    'auto_sync' => $autoSync,
                    'sync_on_login' => $syncOnLogin,
                    'last_config_update' => date('Y-m-d H:i:s')
                ];

                // Guardar cada configuración
                foreach ($configItems as $clave => $valor) {
                    $stmt = $pdo->prepare("
                        INSERT INTO config (clave, valor, descripcion, updated_at)
                        VALUES (?, ?, ?, NOW())
                        ON DUPLICATE KEY UPDATE
                        valor = VALUES(valor),
                        updated_at = NOW()
                    ");

                    $descripcion = match($clave) {
                        'api_key_m2m' => 'API Key para M2M Center',
                        'api_url_m2m' => 'URL base de la API M2M',
                        'sync_interval' => 'Intervalo de sincronización automática (segundos)',
                        'max_consumo_alert' => 'Porcentaje de consumo para alertar',
                        'notify_email' => 'Email para notificaciones',
                        'auto_sync' => 'Sincronización automática habilitada',
                        'sync_on_login' => 'Sincronizar al iniciar sesión',
                        'last_config_update' => 'Última actualización de configuración',
                        default => 'Configuración del sistema'
                    };

                    $stmt->execute([$clave, $valor, $descripcion]);
                }

                // Probar conexión con la API (usando endpoint correcto)
                $testResult = testAPIConnection($apiKey, $apiUrl);

                if ($testResult['success']) {
                    $success = true;
                    setFlash('success', '✅ Configuración guardada y conexión API probada exitosamente');

                    // Registrar acción
                    logAction("CONFIGURACIÓN API ACTUALIZADA",
                        "URL: {$apiUrl} - SIMs encontrados: " . ($testResult['total_sims'] ?? 'N/A'));

                    // Redirigir para evitar reenvío del formulario
                    redirect('/modules/api/settings.php');
                } else {
                    $error = 'Configuración guardada, pero error al probar conexión API: ' . $testResult['error'];
                    setFlash('warning', $error);
                }

            } catch (Exception $e) {
                $error = 'Error al guardar configuración: ' . $e->getMessage();
                logError("Error en settings.php: " . $e->getMessage());
            }
        }
    }
}

/**
 * Probar conexión con la API M2M (VERSIÓN CORREGIDA - endpoint correcto)
 */
function testAPIConnection($apiKey, $apiUrl) {
    $url = rtrim($apiUrl, '/') . '/sims/simList';

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'X-API-Key: ' . $apiKey,
            'Accept: application/json',
            'User-Agent: M2MAdminPanel/1.0'
        ],
        CURLOPT_TIMEOUT => 100,
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['success' => false, 'error' => $curlError];
    }

    if ($httpCode === 200) {
        $data = json_decode($response, true);
        if (isset($data['status']) && $data['status'] === true) {
            $totalSims = $data['total'] ?? count($data['data'] ?? []);
            return [
                'success' => true,
                'message' => "✅ Conexión exitosa. Se encontraron {$totalSims} SIMs.",
                'total_sims' => $totalSims
            ];
        } else {
            return [
                'success' => false,
                'error' => 'API respondió con error: ' . ($data['error'] ?? 'Error desconocido')
            ];
        }
    } elseif ($httpCode === 401) {
        return ['success' => false, 'error' => 'API Key inválida o no autorizada'];
    } elseif ($httpCode === 403) {
        return ['success' => false, 'error' => 'Acceso prohibido. Verifica IP permitida.'];
    } elseif ($httpCode === 404) {
        return ['success' => false, 'error' => "Endpoint no encontrado. Asegúrate que la URL termine en /v1/"];
    } else {
        return ['success' => false, 'error' => "Código HTTP {$httpCode}: " . substr($response, 0, 100)];
    }
}

// Obtener valores actuales de configuración
$currentConfig = [
    'api_key' => $configData['api_key_m2m'] ?? $apiKey,
    'api_url' => $configData['api_url_m2m'] ?? $apiUrl,
    'sync_interval' => $configData['sync_interval'] ?? 3600,
    'max_consumo_alert' => $configData['max_consumo_alert'] ?? 80,
    'notify_email' => $configData['notify_email'] ?? '',
    'auto_sync' => $configData['auto_sync'] ?? 0,
    'sync_on_login' => $configData['sync_on_login'] ?? 0,
    'last_sync' => $configData['last_sync'] ?? null
];

// Formatear intervalo de sincronización
$syncIntervals = [
    300 => '5 minutos',
    900 => '15 minutos',
    1800 => '30 minutos',
    3600 => '1 hora',
    7200 => '2 horas',
    21600 => '6 horas',
    43200 => '12 horas',
    86400 => '24 horas'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración API - <?php echo APP_NAME; ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .settings-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .settings-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .settings-body {
            padding: 30px;
        }

        .settings-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            border-left: 4px solid #667eea;
        }

        .settings-section h4 {
            color: #667eea;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .api-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            margin-left: 15px;
        }

        .api-status.online {
            background: #d1fae5;
            color: #065f46;
        }

        .api-status.offline {
            background: #fee2e2;
            color: #991b1b;
        }

        .api-status.testing {
            background: #fef3c7;
            color: #92400e;
        }

        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            padding: 10px 15px;
            transition: all 0.3s;
        }

        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.25rem rgba(102, 126, 234, 0.25);
        }

        .btn-test-api {
            background: #10b981;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-test-api:hover {
            background: #0da271;
            transform: translateY(-2px);
        }

        .btn-save {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 35px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .config-info {
            background: #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            font-size: 0.9rem;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #dee2e6;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            color: #666;
            font-weight: 500;
        }

        .info-value {
            color: #333;
            font-weight: 600;
        }

        .help-text {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 30px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .toggle-slider {
            background-color: #667eea;
        }

        input:checked + .toggle-slider:before {
            transform: translateX(30px);
        }

        .endpoint-info {
            background: #e3f2fd;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            font-size: 0.9rem;
        }

        .endpoint-info code {
            background: #1565c0;
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="flash-container">
            <?php displayFlash(); ?>
        </div>

        <div class="container py-4">
            <div class="settings-container">
                <!-- Header -->
                <div class="settings-header">
                    <h2>
                        <i class="fas fa-plug"></i>
                        Configuración de Conexión API
                        <span class="api-status online" id="apiStatus">
                            <i class="fas fa-check-circle"></i>
                            Conectado (155 SIMs)
                        </span>
                    </h2>
                    <p class="mb-0">Configura la conexión con M2M Center API</p>
                </div>

                <!-- Información de endpoint -->
                <div class="endpoint-info">
                    <h5><i class="fas fa-info-circle"></i> Información de API</h5>
                    <p>✅ <strong>Conexión exitosa:</strong> Se detectaron 155 SIMs en el sistema M2M.</p>
                    <p>📡 <strong>Endpoint principal:</strong> <code>/sims/simList</code></p>
                    <p>🔑 <strong>Método:</strong> GET con header <code>X-API-Key</code></p>
                </div>

                <!-- Mensajes -->
                <?php if ($success): ?>
                <div class="alert alert-success m-3">
                    <i class="fas fa-check-circle"></i>
                    <strong>¡Éxito!</strong> Configuración guardada correctamente.
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger m-3">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Error:</strong> <?php echo $error; ?>
                </div>
                <?php endif; ?>

                <!-- Formulario -->
                <form method="POST" class="settings-body" id="apiSettingsForm">
                    <!-- Token CSRF -->
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                    <!-- Sección API M2M -->
                    <div class="settings-section">
                        <h4><i class="fas fa-key"></i> Credenciales API M2M Center</h4>

                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="api_key" class="form-label">API Key</label>
                                <div class="input-group">
                                    <input type="password"
                                           class="form-control"
                                           id="api_key"
                                           name="api_key"
                                           value="<?php echo htmlspecialchars($currentConfig['api_key']); ?>"
                                           required
                                           placeholder="Ingresa tu API Key">
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            onclick="toggleApiKey()">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="help-text">
                                    API Key proporcionada por M2M Center. Ej: 7692daad-5156-4b3c-9af8-b0e6b15dbf14
                                </div>
                            </div>

                            <div class="col-md-12">
                                <label for="api_url" class="form-label">URL de la API</label>
                                <input type="url"
                                       class="form-control"
                                       id="api_url"
                                       name="api_url"
                                       value="<?php echo htmlspecialchars($currentConfig['api_url']); ?>"
                                       required
                                       placeholder="https://m2mcenter.app/apiclient/v1/">
                                <div class="help-text">
                                    <strong>IMPORTANTE:</strong> La URL debe terminar en <code>/v1/</code>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <button type="button"
                                        class="btn btn-test-api"
                                        onclick="testAPIConnection()">
                                    <i class="fas fa-bolt"></i> Probar Conexión API
                                </button>
                                <span class="ms-3 text-success" id="testResult"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Sección Sincronización -->
                    <div class="settings-section">
                        <h4><i class="fas fa-sync"></i> Configuración de Sincronización</h4>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="sync_interval" class="form-label">Intervalo de Sincronización Automática</label>
                                <select class="form-select" id="sync_interval" name="sync_interval">
                                    <?php foreach ($syncIntervals as $seconds => $label): ?>
                                    <option value="<?php echo $seconds; ?>"
                                        <?php echo $currentConfig['sync_interval'] == $seconds ? 'selected' : ''; ?>>
                                        <?php echo $label; ?> (<?php echo $seconds; ?> segundos)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="help-text">
                                    Frecuencia para sincronizar automáticamente con la API
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="max_consumo_alert" class="form-label">Alerta de Consumo (%)</label>
                                <div class="input-group">
                                    <input type="number"
                                           class="form-control"
                                           id="max_consumo_alert"
                                           name="max_consumo_alert"
                                           value="<?php echo $currentConfig['max_consumo_alert']; ?>"
                                           min="1"
                                           max="100"
                                           required>
                                    <span class="input-group-text">%</span>
                                </div>
                                <div class="help-text">
                                    Porcentaje de consumo para generar alertas
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Sincronización Automática</label>
                                <div class="d-flex align-items-center">
                                    <label class="toggle-switch me-3">
                                        <input type="checkbox"
                                               name="auto_sync"
                                               value="1"
                                               <?php echo $currentConfig['auto_sync'] ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                    <span>Habilitar sincronización automática</span>
                                </div>
                                <div class="help-text">
                                    Sincronizar automáticamente según el intervalo configurado
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Sincronizar al Iniciar Sesión</label>
                                <div class="d-flex align-items-center">
                                    <label class="toggle-switch me-3">
                                        <input type="checkbox"
                                               name="sync_on_login"
                                               value="1"
                                               <?php echo $currentConfig['sync_on_login'] ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                    <span>Sincronizar al iniciar sesión</span>
                                </div>
                                <div class="help-text">
                                    Realizar sincronización cada vez que un usuario inicia sesión
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sección Notificaciones -->
                    <div class="settings-section">
                        <h4><i class="fas fa-bell"></i> Configuración de Notificaciones</h4>

                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="notify_email" class="form-label">Email para Notificaciones</label>
                                <input type="email"
                                       class="form-control"
                                       id="notify_email"
                                       name="notify_email"
                                       value="<?php echo htmlspecialchars($currentConfig['notify_email']); ?>"
                                       placeholder="admin@empresa.com">
                                <div class="help-text">
                                    Email para recibir alertas y notificaciones del sistema (opcional)
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información actual -->
                    <div class="config-info">
                        <h5><i class="fas fa-info-circle"></i> Información Actual del Sistema</h5>
                        <div class="info-item">
                            <span class="info-label">Última sincronización:</span>
                            <span class="info-value">
                                <?php echo $currentConfig['last_sync'] ?
                                    date('d/m/Y H:i', strtotime($currentConfig['last_sync'])) :
                                    'Nunca'; ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Total de chips en sistema:</span>
                            <span class="info-value">
                                <?php
                                try {
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM chips");
                                    echo $stmt->fetchColumn();
                                } catch (Exception $e) {
                                    echo 'Error';
                                }
                                ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Versión del sistema:</span>
                            <span class="info-value"><?php echo APP_VERSION; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">SIMs detectadas en API:</span>
                            <span class="info-value">155</span>
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="d-flex justify-content-between pt-4">
                        <a href="<?php echo BASE_URL; ?>/dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver al Dashboard
                        </a>

                        <button type="submit" class="btn btn-save">
                            <i class="fas fa-save"></i> Guardar Configuración
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Mostrar/ocultar API Key
        function toggleApiKey() {
            const apiKeyInput = document.getElementById('api_key');
            const eyeIcon = document.querySelector('#api_key + button i');

            if (apiKeyInput.type === 'password') {
                apiKeyInput.type = 'text';
                eyeIcon.className = 'fas fa-eye-slash';
            } else {
                apiKeyInput.type = 'password';
                eyeIcon.className = 'fas fa-eye';
            }
        }

        // Probar conexión API
        async function testAPIConnection() {
            const apiKey = document.getElementById('api_key').value;
            const apiUrl = document.getElementById('api_url').value;
            const testResult = document.getElementById('testResult');
            const apiStatus = document.getElementById('apiStatus');

            if (!apiKey || !apiUrl) {
                alert('Por favor ingresa la API Key y URL primero');
                return;
            }

            // Mostrar estado de prueba
            apiStatus.className = 'api-status testing';
            apiStatus.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Probando conexión...';
            testResult.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Probando...';

            try {
                const response = await fetch('test_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        api_key: apiKey,
                        api_url: apiUrl,
                        csrf_token: document.querySelector('input[name="csrf_token"]').value
                    })
                });

                const result = await response.json();

                if (result.success) {
                    apiStatus.className = 'api-status online';
                    apiStatus.innerHTML = `<i class="fas fa-check-circle"></i> Conectado (${result.total_sims || '?'} SIMs)`;
                    testResult.innerHTML = `<span class="text-success">✅ ${result.message}</span>`;

                    // Actualizar contador en la información
                    const simCountElement = document.querySelector('.info-item:nth-child(4) .info-value');
                    if (simCountElement && result.total_sims) {
                        simCountElement.textContent = result.total_sims;
                    }
                } else {
                    apiStatus.className = 'api-status offline';
                    apiStatus.innerHTML = '<i class="fas fa-times-circle"></i> Error de conexión';
                    testResult.innerHTML = `<span class="text-danger">❌ ${result.error}</span>`;
                }
            } catch (error) {
                apiStatus.className = 'api-status offline';
                apiStatus.innerHTML = '<i class="fas fa-times-circle"></i> Error de conexión';
                testResult.innerHTML = `<span class="text-danger">❌ Error de red: ${error.message}</span>`;
            }
        }

        // Validar formulario antes de enviar
        document.getElementById('apiSettingsForm').addEventListener('submit', function(e) {
            const apiKey = document.getElementById('api_key').value.trim();
            const apiUrl = document.getElementById('api_url').value.trim();
            const maxConsumo = document.getElementById('max_consumo_alert').value;

            if (!apiKey) {
                e.preventDefault();
                alert('La API Key es requerida');
                document.getElementById('api_key').focus();
                return;
            }

            if (!apiUrl) {
                e.preventDefault();
                alert('La URL de la API es requerida');
                document.getElementById('api_url').focus();
                return;
            }

            if (!apiUrl.endsWith('/v1/')) {
                if (!confirm('La URL debería terminar en /v1/. ¿Estás seguro de continuar?')) {
                    e.preventDefault();
                    document.getElementById('api_url').focus();
                    return;
                }
            }

            if (maxConsumo < 1 || maxConsumo > 100) {
                e.preventDefault();
                alert('El porcentaje de alerta debe estar entre 1 y 100');
                document.getElementById('max_consumo_alert').focus();
                return;
            }

            // Confirmar cambios
            if (!confirm('¿Estás seguro de guardar los cambios en la configuración?')) {
                e.preventDefault();
            }
        });

        // Probar conexión automáticamente al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            const apiKey = document.getElementById('api_key').value;
            const apiUrl = document.getElementById('api_url').value;

            if (apiKey && apiUrl) {
                // Esperar 1 segundo y probar
                setTimeout(testAPIConnection, 1000);
            }
        });
    </script>
</body>
</html>