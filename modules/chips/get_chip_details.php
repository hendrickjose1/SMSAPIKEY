<?php
// /home/hentech.cl/m2m.hentech.cl/modules/api/get_chip_details.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

protectPage();

// Obtener ICC desde parámetros
$icc = $_GET['icc'] ?? '';

if (empty($icc)) {
    die(json_encode(['success' => false, 'error' => 'ICC requerido']));
}

// Obtener detalles desde API M2M
$response = callM2MApi("sims/simDetails/icc/{$icc}", 'GET');

if (!$response || $response['status'] !== 200) {
    $error = $response['data']['error'] ?? 'Error al obtener detalles';
    die(json_encode(['success' => false, 'error' => $error]));
}

$apiData = $response['data'] ?? [];

if (!isset($apiData['status']) || $apiData['status'] !== true) {
    die(json_encode(['success' => false, 'error' => $apiData['error'] ?? 'Error desconocido']));
}

// Formatear respuesta
$chipData = $apiData['data'] ?? [];

// Mapear datos a nuestro formato
$formattedData = [
    'chip_id' => $chipData['icc'] ?? '',
    'numero_telefono' => $chipData['msisdn'] ?? '',
    'imei' => $chipData['imei'] ?? '',
    'imsi' => $chipData['imsi'] ?? '',
    'plan' => $chipData['planName'] ?? '',
    'plan_code' => $chipData['planCode'] ?? '',
    'operador' => $chipData['operator'] ?? '',
    'estado' => mapM2MStatus($chipData['simCycleState'] ?? ''),
    'sim_type' => $chipData['simType'] ?? '',
    'apn' => $chipData['apn'] ?? '',
    'ip' => $chipData['ip'] ?? '',
    'gprs_status' => $chipData['gprsStatus'] ?? 0,
    'ultima_conexion' => $chipData['lastConnStart'] ?? '',
    'latitud' => $chipData['latitude'] ?? 0,
    'longitud' => $chipData['longitude'] ?? 0,
    'consumo_mensual_mb' => calculateMB($chipData['consumptionMonthlyData'] ?? 0),
    'consumo_diario_mb' => calculateMB($chipData['consumptionDailyData'] ?? 0),
    'fabricante' => $chipData['commModuleManufacturer'] ?? '',
    'modelo' => $chipData['commModuleModel'] ?? '',
    'campo_personalizado1' => $chipData['customField1'] ?? '',
    'campo_personalizado2' => $chipData['customField2'] ?? ''
];

echo json_encode([
    'success' => true,
    'message' => $apiData['message'] ?? '',
    'data' => $formattedData,
    'raw_data' => $chipData // Para depuración
]);

// Funciones auxiliares (copiadas de sync.php)
function mapM2MStatus($m2mStatus) {
    $statusMap = [
        'ACTIVATED' => 'activo',
        'DEACTIVATED' => 'inactivo',
        'SUSPENDED' => 'suspendido',
        'BLOCKED' => 'bloqueado'
    ];
    return $statusMap[strtoupper($m2mStatus)] ?? 'inactivo';
}

function calculateMB($bytes) {
    return round($bytes / 1048576, 2);
}
?>