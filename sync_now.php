<?php
// /home/hentech.cl/m2m.hentech.cl/sync_now.php
require_once 'includes/config.php';
require_once 'includes/database.php';

echo "<h2>🔄 SINCRONIZACIÓN MANUAL INMEDIATA</h2>";

// Simular sesión de admin
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'admin';

// 1. Obtener datos de la API
echo "<h3>1. Obteniendo datos de API M2M...</h3>";

$apiKey = M2M_API_KEY;
$url = M2M_BASE_URL . 'sims/simList';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'X-API-Key: ' . $apiKey,
        'Accept: application/json',
        'User-Agent: M2MAdminPanel/1.0'
    ],
    CURLOPT_TIMEOUT => 60,
    CURLOPT_SSL_VERIFYPEER => true
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    die("❌ Error HTTP {$httpCode} al conectar con API");
}

$data = json_decode($response, true);

if (!isset($data['status']) || $data['status'] !== true) {
    die("❌ API respondió con error: " . ($data['error'] ?? 'Error desconocido'));
}

$sims = $data['data'] ?? [];
$totalSims = $data['total'] ?? count($sims);

echo "✅ API: <strong>{$totalSims} SIMs encontrados</strong><br>";
echo "Muestra (primer SIM):<br>";
echo "<pre>";
print_r($sims[0] ?? 'No hay datos');
echo "</pre>";

// 2. Conectar a base de datos
echo "<h3>2. Conectando a base de datos...</h3>";

try {
    $pdo = db();
    echo "✅ Conexión exitosa<br>";

    // 3. Insertar/actualizar SIMs
    echo "<h3>3. Sincronizando SIMs...</h3>";

    $inserted = 0;
    $updated = 0;
    $errors = 0;
    $batchSize = 20; // Procesar en lotes pequeños

    $total = count($sims);
    echo "Procesando {$total} SIMs en lotes de {$batchSize}...<br>";

    for ($i = 0; $i < $total; $i += $batchSize) {
        $batch = array_slice($sims, $i, $batchSize);
        $batchNum = ($i / $batchSize) + 1;
        $totalBatches = ceil($total / $batchSize);

        echo "Lote {$batchNum}/{$totalBatches}... ";

        foreach ($batch as $sim) {
            $chipId = $sim['icc'] ?? '';
            if (empty($chipId)) {
                $errors++;
                continue;
            }

            // Formatear datos
            $numero = $sim['msisdn'] ?? null;
            $estado = mapEstado($sim['simCycleState'] ?? '');
            $operador = extraerOperador($sim['planName'] ?? '');
            $plan = $sim['planName'] ?? null;
            $planCode = $sim['planCode'] ?? null;
            $imei = $sim['imei'] ?? null;
            $consumo = calcularMB($sim['consumptionMonthlyData'] ?? 0);
            $limite = calcularLimite($sim['planName'] ?? '');

            // Verificar si ya existe
            $stmt = $pdo->prepare("SELECT id FROM chips WHERE chip_id = ?");
            $stmt->execute([$chipId]);
            $existe = $stmt->fetch();

            if ($existe) {
                // Actualizar
                $update = $pdo->prepare("
                    UPDATE chips
                    SET numero_telefono = ?, estado = ?, operador = ?, plan = ?,
                        plan_code = ?, imei = ?, consumo_mb = ?, limite_mb = ?,
                        last_sync = NOW(), updated_at = NOW()
                    WHERE chip_id = ?
                ");

                if ($update->execute([$numero, $estado, $operador, $plan, $planCode, $imei, $consumo, $limite, $chipId])) {
                    $updated++;
                } else {
                    $errors++;
                }
            } else {
                // Insertar nuevo
                $insert = $pdo->prepare("
                    INSERT INTO chips (
                        chip_id, numero_telefono, estado, operador, plan,
                        plan_code, imei, consumo_mb, limite_mb, last_sync, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");

                if ($insert->execute([$chipId, $numero, $estado, $operador, $plan, $planCode, $imei, $consumo, $limite])) {
                    $inserted++;
                } else {
                    $errors++;
                }
            }
        }

        echo "OK<br>";
        flush();

        // Pequeña pausa entre lotes
        if ($i + $batchSize < $total) {
            sleep(1);
        }
    }

    echo "<h3>✅ Sincronización completada</h3>";
    echo "Resultados:<br>";
    echo "- Total en API: {$totalSims}<br>";
    echo "- Nuevos insertados: {$inserted}<br>";
    echo "- Actualizados: {$updated}<br>";
    echo "- Errores: {$errors}<br>";

    // 4. Verificar resultado final
    echo "<h3>4. Verificando base de datos...</h3>";

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM chips");
    $totalDB = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT estado, COUNT(*) as cantidad FROM chips GROUP BY estado");
    $porEstado = $stmt->fetchAll();

    echo "Total en base de datos: <strong>{$totalDB}</strong><br>";
    echo "Distribución por estado:<br>";
    foreach ($porEstado as $row) {
        echo "- {$row['estado']}: {$row['cantidad']}<br>";
    }

    // Mostrar algunos chips
    echo "<h3>5. Muestra de chips sincronizados:</h3>";
    $stmt = $pdo->query("SELECT chip_id, numero_telefono, estado, operador, plan FROM chips LIMIT 10");
    $chips = $stmt->fetchAll();

    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Chip ID</th><th>Número</th><th>Estado</th><th>Operador</th><th>Plan</th></tr>";
    foreach ($chips as $chip) {
        echo "<tr>";
        echo "<td>{$chip['chip_id']}</td>";
        echo "<td>{$chip['numero_telefono']}</td>";
        echo "<td>{$chip['estado']}</td>";
        echo "<td>{$chip['operador']}</td>";
        echo "<td>{$chip['plan']}</td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<br><a href='dashboard.php'>👉 Ir al Dashboard</a>";

} catch (Exception $e) {
    echo "❌ Error de base de datos: " . $e->getMessage();
}

// Funciones auxiliares
function mapEstado($estadoM2M) {
    $estadoM2M = strtoupper($estadoM2M);
    if ($estadoM2M == 'ACTIVATED') return 'activo';
    if ($estadoM2M == 'DEACTIVATED') return 'inactivo';
    if ($estadoM2M == 'SUSPENDED') return 'suspendido';
    if ($estadoM2M == 'BLOCKED') return 'bloqueado';
    return 'inactivo';
}

function extraerOperador($planName) {
    if (stripos($planName, 'Movistar') !== false) return 'Movistar';
    if (stripos($planName, 'Entel') !== false) return 'Entel';
    if (stripos($planName, 'Claro') !== false) return 'Claro';
    if (stripos($planName, 'Wom') !== false) return 'Wom';
    if (stripos($planName, 'VTR') !== false) return 'VTR';
    return 'Desconocido';
}

function calcularMB($bytes) {
    return round($bytes / 1048576, 2); // 1 MB = 1048576 bytes
}

function calcularLimite($planName) {
    if (preg_match('/(\d+)\s*MB/i', $planName, $matches)) {
        return intval($matches[1]);
    }
    if (preg_match('/(\d+)\s*GB/i', $planName, $matches)) {
        return intval($matches[1]) * 1024;
    }
    return 1024; // Default 1GB
}
?>