<?php
// /home/hentech.cl/m2m.hentech.cl/modules/reports/index.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

// Proteger la página - requiere permisos
protectPage();
if (!canPerformAction('view_reports')) {
    setFlash('danger', 'No tienes permisos para ver reportes');
    redirect('../../dashboard.php');
}

// Obtener parámetros de fecha
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$tipo_reporte = $_GET['tipo_reporte'] ?? 'general';

// Validar fechas
if ($fecha_inicio > $fecha_fin) {
    $temp = $fecha_inicio;
    $fecha_inicio = $fecha_fin;
    $fecha_fin = $temp;
}

// Obtener estadísticas
$db = getDatabase();
$pdo = $db->getConnection();

// Estadísticas generales
$stats = [
    'total_chips' => 0,
    'chips_activos' => 0,
    'chips_inactivos' => 0,
    'consumo_total' => 0,
    'acciones_totales' => 0,
    'usuarios_activos' => 0
];

try {
    // Total chips
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM chips");
    $stats['total_chips'] = $stmt->fetch()['total'];

    // Chips activos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM chips WHERE estado = 'activo'");
    $stats['chips_activos'] = $stmt->fetch()['total'];

    // Chips inactivos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM chips WHERE estado = 'inactivo'");
    $stats['chips_inactivos'] = $stmt->fetch()['total'];

    // Consumo total
    $stmt = $pdo->query("SELECT SUM(consumo_mb) as total FROM chips");
    $stats['consumo_total'] = $stmt->fetch()['total'] ?? 0;

    // Acciones totales
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM acciones_chips");
    $stats['acciones_totales'] = $stmt->fetch()['total'];

    // Usuarios activos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios WHERE activo = 1");
    $stats['usuarios_activos'] = $stmt->fetch()['total'];

    // Consumo por operador
    $stmt = $pdo->query("
        SELECT operador,
               COUNT(*) as cantidad,
               SUM(consumo_mb) as consumo_total,
               AVG(consumo_mb) as consumo_promedio
        FROM chips
        WHERE operador IS NOT NULL
        GROUP BY operador
        ORDER BY consumo_total DESC
    ");
    $consumo_operador = $stmt->fetchAll();

    // Acciones por usuario
    $stmt = $pdo->query("
        SELECT u.nombre,
               COUNT(a.id) as total_acciones,
               DATE_FORMAT(MAX(a.created_at), '%d/%m/%Y') as ultima_accion
        FROM acciones_chips a
        JOIN usuarios u ON a.usuario_id = u.id
        GROUP BY u.id
        ORDER BY total_acciones DESC
        LIMIT 10
    ");
    $acciones_usuario = $stmt->fetchAll();

    // Evolución mensual de chips
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as mes,
               COUNT(*) as nuevos_chips,
               SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) as activos_mes
        FROM chips
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY mes DESC
        LIMIT 6
    ");
    $evolucion_mensual = $stmt->fetchAll();

} catch (Exception $e) {
    $error = "Error al generar reportes: " . $e->getMessage();
}

// Si se solicita exportar
if (isset($_GET['export'])) {
    exportReport($_GET['export'], $stats, $consumo_operador, $acciones_usuario, $evolucion_mensual);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes del Sistema - <?php echo APP_NAME; ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .reports-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .reports-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .reports-body {
            padding: 30px;
        }

        .filter-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            border-left: 4px solid #667eea;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #667eea;
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: #333;
            margin: 10px 0;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .chart-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .chart-card h4 {
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .export-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .btn-export {
            background: #10b981;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-export:hover {
            background: #0da271;
            transform: translateY(-2px);
        }

        .btn-export.pdf { background: #ef4444; }
        .btn-export.pdf:hover { background: #dc2626; }

        .btn-export.excel { background: #10b981; }
        .btn-export.excel:hover { background: #0da271; }

        .btn-export.csv { background: #3b82f6; }
        .btn-export.csv:hover { background: #2563eb; }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }

        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="container py-4">
            <div class="reports-container">
                <!-- Header -->
                <div class="reports-header">
                    <h2>
                        <i class="fas fa-chart-bar"></i>
                        Reportes del Sistema
                    </h2>
                    <p class="mb-0">Estadísticas y análisis del sistema M2M</p>
                </div>

                <!-- Filtros -->
                <div class="filter-card">
                    <h4><i class="fas fa-filter"></i> Filtros de Reporte</h4>
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Fecha Inicio</label>
                            <input type="date" class="form-control" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Fecha Fin</label>
                            <input type="date" class="form-control" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Tipo de Reporte</label>
                            <select class="form-select" name="tipo_reporte">
                                <option value="general" <?php echo $tipo_reporte == 'general' ? 'selected' : ''; ?>>General</option>
                                <option value="chips" <?php echo $tipo_reporte == 'chips' ? 'selected' : ''; ?>>Chips</option>
                                <option value="usuarios" <?php echo $tipo_reporte == 'usuarios' ? 'selected' : ''; ?>>Usuarios</option>
                                <option value="consumo" <?php echo $tipo_reporte == 'consumo' ? 'selected' : ''; ?>>Consumo</option>
                            </select>
                        </div>

                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Generar Reporte
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Botones de exportación -->
                <div class="export-buttons">
                    <a href="?export=pdf&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&tipo_reporte=<?php echo $tipo_reporte; ?>"
                       class="btn-export pdf">
                        <i class="fas fa-file-pdf"></i> Exportar PDF
                    </a>
                    <a href="?export=excel&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&tipo_reporte=<?php echo $tipo_reporte; ?>"
                       class="btn-export excel">
                        <i class="fas fa-file-excel"></i> Exportar Excel
                    </a>
                    <a href="?export=csv&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&tipo_reporte=<?php echo $tipo_reporte; ?>"
                       class="btn-export csv">
                        <i class="fas fa-file-csv"></i> Exportar CSV
                    </a>
                    <a href="?export=print&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&tipo_reporte=<?php echo $tipo_reporte; ?>"
                       class="btn-export" onclick="window.print(); return false;">
                        <i class="fas fa-print"></i> Imprimir
                    </a>
                </div>

                <!-- Estadísticas principales -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-sim-card"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($stats['total_chips']); ?></div>
                        <div class="stat-label">Total de Chips</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($stats['chips_activos']); ?></div>
                        <div class="stat-label">Chips Activos</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($stats['chips_inactivos']); ?></div>
                        <div class="stat-label">Chips Inactivos</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($stats['consumo_total'], 1); ?> GB</div>
                        <div class="stat-label">Consumo Total</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($stats['acciones_totales']); ?></div>
                        <div class="stat-label">Acciones Totales</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($stats['usuarios_activos']); ?></div>
                        <div class="stat-label">Usuarios Activos</div>
                    </div>
                </div>

                <!-- Gráficos -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="chart-card">
                            <h4><i class="fas fa-chart-pie"></i> Consumo por Operador</h4>
                            <?php if (empty($consumo_operador)): ?>
                                <div class="no-data">
                                    <i class="fas fa-chart-pie"></i>
                                    <p>No hay datos de consumo</p>
                                </div>
                            <?php else: ?>
                                <canvas id="operadorChart" height="250"></canvas>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="chart-card">
                            <h4><i class="fas fa-chart-line"></i> Evolución Mensual</h4>
                            <?php if (empty($evolucion_mensual)): ?>
                                <div class="no-data">
                                    <i class="fas fa-chart-line"></i>
                                    <p>No hay datos históricos</p>
                                </div>
                            <?php else: ?>
                                <canvas id="evolucionChart" height="250"></canvas>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tablas -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="table-container">
                            <h4><i class="fas fa-sim-card"></i> Consumo por Operador</h4>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Operador</th>
                                            <th>Chips</th>
                                            <th>Consumo Total</th>
                                            <th>Promedio</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($consumo_operador)): ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">No hay datos</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($consumo_operador as $op): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($op['operador']); ?></td>
                                                <td><?php echo $op['cantidad']; ?></td>
                                                <td><?php echo number_format($op['consumo_total'], 1); ?> MB</td>
                                                <td><?php echo number_format($op['consumo_promedio'], 1); ?> MB</td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="table-container">
                            <h4><i class="fas fa-users"></i> Acciones por Usuario</h4>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Usuario</th>
                                            <th>Acciones</th>
                                            <th>Última Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($acciones_usuario)): ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">No hay datos</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($acciones_usuario as $usuario): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                                                <td><?php echo $usuario['total_acciones']; ?></td>
                                                <td><?php echo $usuario['ultima_accion']; ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Resumen ejecutivo -->
                <div class="chart-card mt-4">
                    <h4><i class="fas fa-file-alt"></i> Resumen Ejecutivo</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Hallazgos Principales</h5>
                            <ul>
                                <li><strong>Total de chips registrados:</strong> <?php echo number_format($stats['total_chips']); ?></li>
                                <li><strong>Tasa de activación:</strong> <?php echo $stats['total_chips'] > 0 ? number_format(($stats['chips_activos'] / $stats['total_chips']) * 100, 1) : 0; ?>%</li>
                                <li><strong>Consumo promedio por chip:</strong> <?php echo $stats['total_chips'] > 0 ? number_format($stats['consumo_total'] / $stats['total_chips'], 1) : 0; ?> MB</li>
                                <li><strong>Acciones por usuario:</strong> <?php echo $stats['usuarios_activos'] > 0 ? number_format($stats['acciones_totales'] / $stats['usuarios_activos'], 1) : 0; ?></li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h5>Recomendaciones</h5>
                            <ul>
                                <li>✅ Monitorear chips inactivos para optimizar recursos</li>
                                <li>✅ Revisar consumo de operadores con mayor uso</li>
                                <li>✅ Capacitar usuarios con menor actividad</li>
                                <li>✅ Programar sincronizaciones regulares</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Información del reporte -->
                <div class="text-center text-muted mt-4">
                    <p>
                        <i class="fas fa-info-circle"></i>
                        Reporte generado el <?php echo date('d/m/Y H:i:s'); ?> •
                        Período: <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> al <?php echo date('d/m/Y', strtotime($fecha_fin)); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Gráfico de consumo por operador
        <?php if (!empty($consumo_operador)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const operadorCtx = document.getElementById('operadorChart');
            if (operadorCtx) {
                const operadores = <?php echo json_encode(array_column($consumo_operador, 'operador')); ?>;
                const consumos = <?php echo json_encode(array_column($consumo_operador, 'consumo_total')); ?>;
                const colores = ['#667eea', '#764ba2', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'];

                new Chart(operadorCtx, {
                    type: 'bar',
                    data: {
                        labels: operadores,
                        datasets: [{
                            label: 'Consumo (MB)',
                            data: consumos,
                            backgroundColor: colores,
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.dataset.label + ': ' + context.parsed.y.toLocaleString() + ' MB';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Consumo (MB)'
                                }
                            }
                        }
                    }
                });
            }

            // Gráfico de evolución mensual
            const evolucionCtx = document.getElementById('evolucionChart');
            if (evolucionCtx) {
                const meses = <?php echo json_encode(array_column($evolucion_mensual, 'mes')); ?>;
                const nuevos = <?php echo json_encode(array_column($evolucion_mensual, 'nuevos_chips')); ?>;
                const activos = <?php echo json_encode(array_column($evolucion_mensual, 'activos_mes')); ?>;

                // Formatear meses (MM/YYYY -> MMM YY)
                const mesesFormateados = meses.map(mes => {
                    const [year, month] = mes.split('-');
                    const date = new Date(year, month - 1);
                    return date.toLocaleDateString('es-ES', { month: 'short', year: '2-digit' });
                });

                new Chart(evolucionCtx, {
                    type: 'line',
                    data: {
                        labels: mesesFormateados.reverse(),
                        datasets: [
                            {
                                label: 'Nuevos Chips',
                                data: nuevos.reverse(),
                                borderColor: '#667eea',
                                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                                fill: true,
                                tension: 0.4
                            },
                            {
                                label: 'Chips Activos',
                                data: activos.reverse(),
                                borderColor: '#10b981',
                                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                fill: true,
                                tension: 0.4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Cantidad'
                                }
                            }
                        }
                    }
                });
            }
        });
        <?php endif; ?>

        // Función para exportar a diferentes formatos
        function exportReport(format) {
            const params = new URLSearchParams(window.location.search);
            params.set('export', format);

            switch(format) {
                case 'pdf':
                    window.open('export_pdf.php?' + params.toString(), '_blank');
                    break;
                case 'excel':
                    window.open('export_excel.php?' + params.toString(), '_blank');
                    break;
                case 'csv':
                    window.open('export_csv.php?' + params.toString(), '_blank');
                    break;
            }
        }

        // Auto-refresh de datos cada 5 minutos
        setInterval(() => {
            console.log('Actualizando datos de reporte...');
            // Solo recargar si la pestaña está activa
            if (!document.hidden) {
                // Podríamos hacer un fetch para actualizar solo las estadísticas
                // Por ahora solo mostramos en consola
            }
        }, 300000);
    </script>
</body>
</html>