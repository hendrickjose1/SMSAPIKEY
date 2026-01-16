<?php
// /home/hentech.cl/m2m.hentech.cl/modules/chips/acciones.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

// Solo aceptar peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['success' => false, 'error' => 'Método no permitido']));
}

// Verificar si es JSON
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    die(json_encode(['success' => false, 'error' => 'Datos inválidos']));
}

// Validar datos
$chipId = $input['chip_id'] ?? 0;
$action = $input['action'] ?? '';
$reason = $input['reason'] ?? '';

if (!$chipId || !$action) {
    die(json_encode(['success' => false, 'error' => 'Datos incompletos']));
}

// Verificar permisos
$allowedActions = ['activar' => 'activate_chips', 'desactivar' => 'deactivate_chips'];
if (isset($allowedActions[$action]) && !canPerformAction($allowedActions[$action])) {
    die(json_encode(['success' => false, 'error' => 'No tienes permisos para esta acción']));
}

// Mapear acción a estado
$statusMap = [
    'activar' => 'activo',
    'desactivar' => 'inactivo',
    'suspendido' => 'suspendido',
    'bloqueado' => 'bloqueado'
];

$status = $statusMap[$action] ?? $action;

// Procesar acción
$db = getDatabase();
$userId = $_SESSION['user_id'];

try {
    $result = $db->updateChipStatus($chipId, $status, $userId, $reason);

    if ($result) {
        // Intentar actualizar también en API M2M si está activo
        if ($status === 'activo' || $status === 'inactivo') {
            updateChipInM2M($chipId, $status);
        }

        echo json_encode([
            'success' => true,
            'message' => 'Chip actualizado correctamente',
            'chip_id' => $chipId,
            'new_status' => $status
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Error al actualizar el chip'
        ]);
    }
} catch (Exception $e) {
    logError("Error en acciones.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor'
    ]);
}

/**
 * Actualizar chip en API M2M
 */
function updateChipInM2M($chipId, $status) {
    $db = getDatabase();
    $chip = $db->getChipById($chipId);

    if (!$chip || empty($chip['chip_id'])) {
        return false;
    }

    // Mapear estado a lo que espera la API M2M
    $m2mState = ($status === 'activo') ? 'ACTIVATED' : 'DEACTIVATED';

    // Preparar datos para la API
    $data = [
        'id' => $chip['chip_id'],
        'state' => $m2mState
    ];

    // Realizar llamada a API M2M
    $response = callM2MApi('sims/changeState', 'POST', $data);

    if ($response && $response['status'] === 200) {
        logAction("Chip actualizado en M2M", "Chip: {$chip['chip_id']} - Estado: {$m2mState}");
        return true;
    } else {
        logError("Error al actualizar chip en M2M: " . json_encode($response));
        return false;
    }
}
?>