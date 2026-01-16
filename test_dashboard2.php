<?php
// test_dashboard2.php
require_once 'includes/config.php';
require_once 'includes/database.php';

$db = getDatabase();
$pdo = $db->getConnection();

// 1. Conteo de chips
$stmt = $pdo->query("SELECT COUNT(*) as total FROM chips");
$total = $stmt->fetch()['total'];
echo "Total chips: {$total}<br>";

// 2. Estadísticas por estado
$stmt = $pdo->query("SELECT estado, COUNT(*) as cantidad FROM chips GROUP BY estado");
$porEstado = $stmt->fetchAll();

echo "Por estado:<br>";
foreach ($porEstado as $row) {
    echo "- {$row['estado']}: {$row['cantidad']}<br>";
}

// 3. Últimas acciones
$stmt = $pdo->query("
    SELECT a.*, u.nombre as usuario_nombre, c.chip_id
    FROM acciones_chips a
    LEFT JOIN usuarios u ON a.usuario_id = u.id
    LEFT JOIN chips c ON a.chip_id = c.id
    ORDER BY a.created_at DESC
    LIMIT 5
");
$acciones = $stmt->fetchAll();

echo "Últimas acciones: " . count($acciones) . "<br>";
?>