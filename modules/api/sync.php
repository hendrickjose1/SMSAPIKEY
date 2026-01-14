<?php
// /home/hentech.cl/m2m.hentech.cl/modules/api/sync.php - VERSIÓN CORREGIDA
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

// Solo aceptar peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['success' => false, 'error' => 'Método no permitido']));
}

// Verificar permisos
protectPage();
if (!canPerformAction('sync_chips')) {
    die(json_encode(['success' => false, 'error' => 'No tienes permisos para sincronizar']));
}

// Obtener listado de SIMs desde API M2M
$response = callM2MApi('sims/simList', 'GET');

if (!$response || $response['status'] !== 200) {
    $error = $response['data']['error'] ?? 'Error de conexión con API M2M';
    logError("Error en sincronización: " . $error);
    die(json_encode(['success' => false, 'error' => $error]));
}

$apiData = $response['data'] ?? [];

if (empty($apiData) || !isset($apiData['data'])) {
    die(json_encode(['success' => false, 'error' => 'No se recibieron datos válidos desde la API']));
}

$simsFromAPI = $apiData['data'] ?? [];
$totalFromAPI = $apiData['total'] ?? count($simsFromAPI);

// Procesar SIMs
$db = getDatabase();
$updated = 0;
$created = 0;
$errors = 0;

foreach ($simsFromAPI as $simData) {
    try {
        // Formatear datos según nuestra estructura
        $formattedChip = [
            'chip_id' => $simData['icc'] ?? '',          // ICC número
            'numero_telefono' => $simData['msisdn'] ?? null,  // Número telefónico
            'estado' => mapM2MStatus($simData['simCycleState'] ?? ''),
            'operador' => extractOperator($simData['planName'] ?? ''),
            'plan' => $simData['planName'] ?? null,
            'plan_code' => $simData['planCode'] ?? null,
            'imei' => $simData['imei'] ?? null,
            'consumo_mb' => calculateMB($simData['consumptionMonthlyData'] ?? 0),
            'limite_mb' => calculateLimit($simData['planName'] ?? ''),
            'sim_type' => $simData['simType'] ?? 'SMART'
        ];

        if (empty($formattedChip['chip_id'])) {
            $errors++;
            continue;
        }

        // Verificar si el chip ya existe
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare("SELECT id FROM chips WHERE chip_id = ?");
        $stmt->execute([$formattedChip['chip_id']]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Actualizar chip existente
            $updateStmt = $pdo->prepare("
                UPDATE chips
                SET numero_telefono = ?,
                    estado = ?,
                    operador = ?,
                    plan = ?,
                    plan_code = ?,
                    imei = ?,
                    consumo_mb = ?,
                    limite_mb = ?,
                    sim_type = ?,
                    last_sync = NOW(),
                    updated_at = NOW()
                WHERE chip_id = ?
            ");

            $result = $updateStmt->execute([
                $formattedChip['numero_telefono'],
                $formattedChip['estado'],
                $formattedChip['operador'],
                $formattedChip['plan'],
                $formattedChip['plan_code'],
                $formattedChip['imei'],
                $formattedChip['consumo_mb'],
                $formattedChip['limite_mb'],
                $formattedChip['sim_type'],
                $formattedChip['chip_id']
            ]);

            if ($result) {
                $updated++;

                // Registrar la actualización
                logAction("CHIP ACTUALIZADO DESDE M2M",
                    "ICC: {$formattedChip['chip_id']} - Estado: {$formattedChip['estado']}");
            } else {
                $errors++;
            }
        } else {
            // Insertar nuevo chip
            $insertStmt = $pdo->prepare("
                INSERT INTO chips (
                    chip_id,
                    numero_telefono,
                    estado,
                    operador,
                    plan,
                    plan_code,
                    imei,
                    consumo_mb,
                    limite_mb,
                    sim_type,
                    last_sync,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");

            $result = $insertStmt->execute([
                $formattedChip['chip_id'],
                $formattedChip['numero_telefono'],
                $formattedChip['estado'],
                $formattedChip['operador'],
                $formattedChip['plan'],
                $formattedChip['plan_code'],
                $formattedChip['imei'],
                $formattedChip['consumo_mb'],
                $formattedChip['limite_mb'],
                $formattedChip['sim_type']
            ]);

            if ($result) {
                $created++;

                // Registrar la creación
                logAction("CHIP CREADO DESDE M2M",
                    "ICC: {$formattedChip['chip_id']} - Estado: {$formattedChip['estado']}");
            } else {
                $errors++;
            }
        }

    } catch (Exception $e) {
        $errors++;
        logError("Error procesando chip: " . $e->getMessage() . " - Data: " . json_encode($simData));
    }
}

// Guardar fecha de última sincronización
try {
    $pdo = $db->getConnection();
    $stmt = $pdo->prepare("
        INSERT INTO config (clave, valor, descripcion)
        VALUES ('last_sync', NOW(), 'Última sincronización con M2M')
        ON DUPLICATE KEY UPDATE valor = NOW(), updated_at = NOW()
    ");
    $stmt->execute();
} catch (Exception $e) {
    logError("Error guardando fecha de sincronización: " . $e->getMessage());
}

// Registrar acción de sincronización
logAction("SINCRONIZACIÓN COMPLETADA",
    "Total API: {$totalFromAPI} - Actualizados: {$updated} - Nuevos: {$created} - Errores: {$errors}");

// Devolver resultados
echo json_encode([
    'success' => true,
    'message' => 'Sincronización completada',
    'total_api' => $totalFromAPI,
    'processed' => count($simsFromAPI),
    'updated' => $updated,
    'created' => $created,
    'errors' => $errors,
    'timestamp' => date('Y-m-d H:i:s')
]);

/**
 * Mapear estado de M2M a nuestro sistema
 */
function mapM2MStatus($m2mStatus) {
    $statusMap = [
        'ACTIVATED' => 'activo',
        'DEACTIVATED' => 'inactivo',
        'SUSPENDED' => 'suspendido',
        'BLOCKED' => 'bloqueado',
        'PENDING' => 'inactivo',
        'ACTIVE' => 'activo',
        'INACTIVE' => 'inactivo'
    ];

    $m2mStatus = strtoupper($m2mStatus);
    return $statusMap[$m2mStatus] ?? 'inactivo';
}

/**
 * Extraer operador del nombre del plan
 */
function extractOperator($planName) {
    if (stripos($planName, 'Movistar') !== false) return 'Movistar';
    if (stripos($planName, 'Entel') !== false) return 'Entel';
    if (stripos($planName, 'Claro') !== false) return 'Claro';
    if (stripos($planName, 'Wom') !== false) return 'Wom';
    if (stripos($planName, 'VTR') !== false) return 'VTR';
    if (stripos($planName, 'Virgin') !== false) return 'Virgin Mobile';
    if (stripos($planName, 'Telsur') !== false) return 'Telsur';
    return 'Desconocido';
}

/**
 * Calcular MB desde bytes
 */
function calculateMB($bytes) {
    return round($bytes / 1048576, 2); // 1 MB = 1048576 bytes
}

/**
 * Calcular límite basado en el plan
 */
function calculateLimit($planName) {
    // Extraer número de MB del nombre del plan
    if (preg_match('/(\d+)\s*MB/i', $planName, $matches)) {
        return intval($matches[1]);
    }

    // Valores por defecto según el plan
    $defaultLimits = [
        '6 MB' => 6,
        '30 MB' => 30,
        '100 MB' => 100,
        '500 MB' => 500,
        '1 GB' => 1024,
        '3 GB' => 3072,
        '5 GB' => 5120,
        '10 GB' => 10240
    ];

    foreach ($defaultLimits as $key => $limit) {
        if (stripos($planName, $key) !== false) {
            return $limit;
        }
    }

    return 1024; // Valor por defecto: 1 GB
}
?>