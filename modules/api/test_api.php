<?php
// /home/hentech.cl/m2m.hentech.cl/modules/api/test_api.php - VERSIÓN CORREGIDA
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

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

// Validar token CSRF
if (!isset($input['csrf_token']) || !validateCSRFToken($input['csrf_token'])) {
    die(json_encode(['success' => false, 'error' => 'Token de seguridad inválido']));
}

$apiKey = $input['api_key'] ?? '';
$apiUrl = $input['api_url'] ?? '';

if (empty($apiKey) || empty($apiUrl)) {
    die(json_encode(['success' => false, 'error' => 'API Key y URL son requeridos']));
}

/**
 * Probar conexión con la API M2M usando el endpoint correcto
 */
function testM2MConnectionCorrect($apiKey, $apiUrl) {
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
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['success' => false, 'error' => 'Error de conexión: ' . $curlError];
    }

    $data = json_decode($response, true);

    if ($httpCode === 200) {
        if (isset($data['status']) && $data['status'] === true) {
            $totalSims = $data['total'] ?? count($data['data'] ?? []);
            $sampleCount = min(3, count($data['data'] ?? []));

            return [
                'success' => true,
                'message' => "✅ Conexión exitosa. Se encontraron {$totalSims} SIMs.",
                'http_code' => $httpCode,
                'total_sims' => $totalSims,
                'sample_data' => array_slice($data['data'] ?? [], 0, $sampleCount),
                'api_structure' => array_keys($data)
            ];
        } else {
            return [
                'success' => false,
                'error' => 'API respondió con error: ' . ($data['error'] ?? 'Error desconocido'),
                'http_code' => $httpCode,
                'api_response' => $data
            ];
        }
    } elseif ($httpCode === 401) {
        return ['success' => false, 'error' => 'API Key inválida o no autorizada (HTTP 401)'];
    } elseif ($httpCode === 403) {
        return ['success' => false, 'error' => 'Acceso prohibido (HTTP 403). Verifica IP permitida.'];
    } elseif ($httpCode === 404) {
        // Intentar con endpoint alternativo
        return testAlternativeEndpoint($apiKey, $apiUrl);
    } else {
        return [
            'success' => false,
            'error' => "Error HTTP {$httpCode}: " . substr($response, 0, 200),
            'http_code' => $httpCode,
            'raw_response' => $response
        ];
    }
}

/**
 * Probar endpoint alternativo (por si cambian la URL)
 */
function testAlternativeEndpoint($apiKey, $apiUrl) {
    // Quitar /v1/ si existe y probar directamente
    $baseUrl = rtrim($apiUrl, '/');
    $baseUrl = preg_replace('/\/v1\/?$/', '', $baseUrl);

    $url = $baseUrl . '/sims/simList';

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'X-API-Key: ' . $apiKey,
            'Accept: application/json',
            'User-Agent: M2MAdminPanel/1.0'
        ],
        CURLOPT_TIMEOUT => 10
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $data = json_decode($response, true);
        if (isset($data['status']) && $data['status'] === true) {
            return [
                'success' => true,
                'message' => "✅ Conexión exitosa (URL alternativa). Se encontraron " . ($data['total'] ?? '?') . " SIMs.",
                'http_code' => $httpCode,
                'note' => 'Usando URL base sin /v1/'
            ];
        }
    }

    return [
        'success' => false,
        'error' => "Endpoint /sims/simList no encontrado (HTTP 404). Verifica que la URL incluya /v1/",
        'suggested_url' => rtrim($apiUrl, '/') . '/sims/simList'
    ];
}

$result = testM2MConnectionCorrect($apiKey, $apiUrl);

// Registrar la prueba
logAction("PRUEBA DE CONEXIÓN API",
    "Resultado: " . ($result['success'] ? 'Éxito' : 'Falló') .
    " - " . ($result['message'] ?? $result['error'] ?? 'Desconocido'));

echo json_encode($result);
?>