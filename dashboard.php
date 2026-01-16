<?php
// panel-m2m/dashboard.php - VERSIÓN CORREGIDA
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/database.php';

// Proteger la página - requiere login
protectPage();

// Obtener estadísticas
$db = getDatabase();
$stats = $db->getChipStats();
$recentActions = $db->getActionHistory(10);

// Determinar clase de alerta según consumo
$alertClass = 'success';
if (!empty($stats['por_estado'])) {
    $consumoPromedio = ($stats['consumo_total'] / max($stats['total'], 1)) / 10;
    if ($consumoPromedio > 70) {
        $alertClass = 'danger';
    } elseif ($consumoPromedio > 50) {
        $alertClass = 'warning';
    }
}

// Obtener chips que necesitan atención
$chipsCriticos = [];
if (!empty($stats['por_estado'])) {
    $chipsCriticos = array_filter($stats['por_estado'], function($estado) {
        return $estado['estado'] === 'bloqueado' || $estado['estado'] === 'suspendido';
    });
}

// Preparar datos para el gráfico
$chartLabels = [];
$chartData = [];
$chartColors = ['#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#3b82f6'];
$chartLabelsSpanish = [
    'activo' => 'Activo',
    'inactivo' => 'Inactivo',
    'suspendido' => 'Suspendido',
    'bloqueado' => 'Bloqueado'
];

if (!empty($stats['por_estado'])) {
    foreach ($stats['por_estado'] as $estado) {
        $chartLabels[] = $chartLabelsSpanish[$estado['estado']] ?? ucfirst($estado['estado']);
        $chartData[] = $estado['cantidad'];
    }
}

// Si no hay datos para el gráfico, usar datos de ejemplo
if (empty($chartData)) {
    $chartLabels = ['Activo', 'Inactivo', 'Suspendido', 'Bloqueado'];
    $chartData = [0, 0, 0, 0];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
        }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }

        /* Sidebar */
        .sidebar {
            background: linear-gradient(180deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            padding: 0;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }

        .sidebar-header {
            padding: 25px 20px;
            background: rgba(0,0,0,0.1);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h3 {
            margin: 0;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .sidebar-menu a {
            color: rgba(255,255,255,0.9);
            display: flex;
            align-items: center;
            padding: 15px 20px;
            text-decoration: none;
            transition: all 0.3s;
            gap: 12px;
        }

        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            padding-left: 25px;
        }

        .sidebar-menu a.active {
            background: rgba(255,255,255,0.15);
            color: white;
            border-left: 4px solid white;
        }

        .sidebar-menu i {
            width: 20px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }

        /* Topbar */
        .topbar {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar-title h1 {
            margin: 0;
            font-size: 1.5rem;
            color: #333;
        }

        .topbar-title p {
            margin: 5px 0 0;
            color: #666;
            font-size: 0.9rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        .stat-card.chips::before { background: linear-gradient(90deg, var(--primary-color), var(--secondary-color)); }
        .stat-card.active::before { background: var(--success-color); }
        .stat-card.warning::before { background: var(--warning-color); }
        .stat-card.danger::before { background: var(--danger-color); }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 1.5rem;
        }

        .stat-card.chips .stat-icon { background: rgba(102, 126, 234, 0.1); color: var(--primary-color); }
        .stat-card.active .stat-icon { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .stat-card.warning .stat-icon { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .stat-card.danger .stat-icon { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin: 10px 0;
            color: #333;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
            margin: 0;
        }

        /* Charts and Tables */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        @media (max-width: 992px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        .chart-container, .table-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .chart-container h3, .table-container h3 {
            margin-top: 0;
            margin-bottom: 20px;
            color: #333;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Action Log */
        .action-log {
            max-height: 400px;
            overflow-y: auto;
        }

        .action-item {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .action-item:last-child {
            border-bottom: none;
        }

        .action-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .action-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .action-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .action-icon.danger { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .action-icon.info { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }

        .action-details {
            flex: 1;
        }

        .action-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }

        .action-description {
            color: #666;
            font-size: 0.85rem;
            margin: 0;
        }

        .action-time {
            color: #999;
            font-size: 0.8rem;
            white-space: nowrap;
        }

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-top: 30px;
        }

        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .quick-action-btn {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            color: #666;
            text-decoration: none;
            transition: all 0.3s;
            display: block;
        }

        .quick-action-btn:hover {
            background: white;
            border-color: var(--primary-color);
            color: var(--primary-color);
            transform: translateY(-3px);
        }

        .quick-action-btn i {
            font-size: 2rem;
            margin-bottom: 10px;
            display: block;
        }

        /* Footer */
        .main-footer {
            margin-top: 50px;
            text-align: center;
            color: #999;
            font-size: 0.9rem;
            padding: 20px;
        }

        /* Chart fix */
        #chipsChart {
            max-height: 300px !important;
            width: 100% !important;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }

            .sidebar-header h3 span,
            .sidebar-menu a span {
                display: none;
            }

            .sidebar-menu a {
                justify-content: center;
                padding: 15px;
            }

            .sidebar-menu a i {
                font-size: 1.2rem;
            }

            .main-content {
                margin-left: 70px;
            }
        }

        /* Loading skeleton */
        .skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* No data message */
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
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="flash-container">
            <?php displayFlash(); ?>
        </div>

        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-title">
                <h1>Dashboard Principal</h1>
                <p>Bienvenido, <?php echo htmlspecialchars($_SESSION['user_name']); ?> • <?php echo date('d/m/Y H:i'); ?></p>
            </div>

            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                </div>
                <div>
                    <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong><br>
                    <small class="text-muted"><?php echo $_SESSION['user_role']; ?></small>
                </div>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card chips">
                <div class="stat-icon">
                    <i class="fas fa-sim-card"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['total']); ?></div>
                <p class="stat-label">Total de Chips</p>
            </div>

            <div class="stat-card active">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number">
                    <?php
                    $activos = 0;
                    if (!empty($stats['por_estado'])) {
                        $activosArray = array_filter($stats['por_estado'], fn($e) => $e['estado'] === 'activo');
                        $activos = !empty($activosArray) ? reset($activosArray)['cantidad'] : 0;
                    }
                    echo number_format($activos);
                    ?>
                </div>
                <p class="stat-label">Chips Activos</p>
            </div>

            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-number">
                    <?php echo count($chipsCriticos); ?>
                </div>
                <p class="stat-label">Chips Críticos</p>
            </div>

            <div class="stat-card danger">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['consumo_total'] ?? 0, 1); ?> GB</div>
                <p class="stat-label">Consumo Total</p>
            </div>
        </div>

        <!-- Charts and Recent Actions -->
        <div class="charts-grid">
            <!-- Chart -->
            <div class="chart-container">
                <h3><i class="fas fa-chart-pie"></i> Distribución de Chips</h3>
                <?php if (empty($chartData) || array_sum($chartData) === 0): ?>
                    <div class="no-data">
                        <i class="fas fa-chart-pie"></i>
                        <p>No hay datos para mostrar</p>
                        <a href="modules/api/settings.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-sync"></i> Sincronizar datos
                        </a>
                    </div>
                <?php else: ?>
                    <canvas id="chipsChart" height="250"></canvas>
                <?php endif; ?>
            </div>

            <!-- Recent Actions -->
            <div class="table-container">
                <h3><i class="fas fa-history"></i> Actividad Reciente</h3>
                <div class="action-log">
                    <?php if (empty($recentActions)): ?>
                        <div class="no-data">
                            <i class="fas fa-inbox"></i>
                            <p>No hay actividad reciente</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentActions as $action): ?>
                        <div class="action-item">
                            <?php
                            $iconClass = 'info';
                            $icon = 'fa-info-circle';

                            if (strpos($action['accion'], 'activ') !== false) {
                                $iconClass = 'success';
                                $icon = 'fa-play-circle';
                            } elseif (strpos($action['accion'], 'desactiv') !== false) {
                                $iconClass = 'danger';
                                $icon = 'fa-stop-circle';
                            } elseif (strpos($action['accion'], 'sincroniz') !== false) {
                                $iconClass = 'warning';
                                $icon = 'fa-sync';
                            }
                            ?>
                            <div class="action-icon <?php echo $iconClass; ?>">
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <div class="action-details">
                                <div class="action-title">
                                    <?php echo htmlspecialchars($action['usuario_nombre']); ?>
                                </div>
                                <p class="action-description">
                                    <?php echo htmlspecialchars($action['accion']); ?> -
                                    <?php echo htmlspecialchars($action['chip_id']); ?>
                                </p>
                            </div>
                            <div class="action-time">
                                <?php echo $action['fecha_formato']; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h3><i class="fas fa-bolt"></i> Acciones Rápidas</h3>
            <div class="quick-actions-grid">
                <a href="modules/chips/index.php?action=add" class="quick-action-btn">
                    <i class="fas fa-plus-circle"></i>
                    <span>Agregar Chip</span>
                </a>
                <a href="#" onclick="syncChips()" class="quick-action-btn">
                    <i class="fas fa-sync"></i>
                    <span>Sincronizar con M2M</span>
                </a>
                <a href="modules/chips/index.php?status=activo" class="quick-action-btn">
                    <i class="fas fa-play"></i>
                    <span>Ver Chips Activos</span>
                </a>
                <a href="modules/reports/index.php" class="quick-action-btn">
                    <i class="fas fa-file-export"></i>
                    <span>Generar Reporte</span>
                </a>
            </div>
        </div>

        <!-- Footer -->
        <div class="main-footer">
            <p>
                <?php echo APP_NAME; ?> v<?php echo APP_VERSION; ?> •
                Última sincronización: <?php echo date('d/m/Y H:i'); ?>
            </p>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Gráfico de distribución de chips - VERSIÓN CORREGIDA
        <?php if (!empty($chartData) && array_sum($chartData) > 0): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('chipsChart');
            if (!ctx) return;

            // Destruir gráfico existente si hay uno
            if (window.chipsChartInstance && typeof window.chipsChartInstance.destroy === 'function') {
                window.chipsChartInstance.destroy();
            }

            // Datos del gráfico
            const chartData = {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($chartData); ?>,
                    backgroundColor: [
                        '#10b981', // activo - verde
                        '#f59e0b', // inactivo - amarillo
                        '#ef4444', // bloqueado - rojo
                        '#8b5cf6', // suspendido - púrpura
                        '#3b82f6'  // otros - azul
                    ],
                    borderWidth: 2,
                    borderColor: '#fff',
                    hoverOffset: 15
                }]
            };

            // Crear gráfico solo una vez
            window.chipsChartInstance = new Chart(ctx, {
                type: 'doughnut',
                data: chartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    },
                    animation: {
                        animateScale: true,
                        animateRotate: true,
                        duration: 2000,
                        easing: 'easeOutQuart'
                    },
                    cutout: '65%'
                }
            });
        });
        <?php endif; ?>

        // Función para sincronizar chips
        async function syncChips() {
            const btn = event?.target?.closest('.quick-action-btn');
            if (btn) {
                const originalHTML = btn.innerHTML;

                // Mostrar loading
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Sincronizando...</span>';
                btn.style.pointerEvents = 'none';

                try {
                    const response = await fetch('modules/api/sync.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        }
                    });

                    const result = await response.json();

                    if (result.success) {
                        alert('✅ Sincronización completada: ' + (result.total_api || 0) + ' chips procesados');
                        // Recargar después de 1 segundo
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    } else {
                        alert('❌ Error: ' + (result.error || 'Error desconocido'));
                    }
                } catch (error) {
                    alert('❌ Error de conexión: ' + error.message);
                } finally {
                    if (btn) {
                        btn.innerHTML = originalHTML;
                        btn.style.pointerEvents = 'auto';
                    }
                }
            } else {
                // Si se llama sin botón (desde consola)
                if (confirm('¿Sincronizar chips con M2M?')) {
                    const response = await fetch('modules/api/sync.php', {
                        method: 'POST'
                    });
                    const result = await response.json();
                    alert(result.success ? '✅ Sincronizado' : '❌ Error: ' + result.error);
                    if (result.success) location.reload();
                }
            }
        }

        // Prevenir recargas automáticas
        let refreshInterval;

        // Solo si realmente necesitas auto-refresh (comentado por defecto)
        /*
        function startAutoRefresh(interval = 300000) { // 5 minutos
            if (refreshInterval) clearInterval(refreshInterval);
            refreshInterval = setInterval(() => {
                console.log('Auto-refresh deshabilitado por rendimiento');
                // location.reload(); // COMENTADO: No recargar automáticamente
            }, interval);
        }

        // Iniciar solo si el usuario está inactivo por mucho tiempo
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                // startAutoRefresh(60000); // 1 minuto cuando la pestaña no está activa
            } else {
                if (refreshInterval) clearInterval(refreshInterval);
            }
        });

        // Iniciar con intervalo largo
        // startAutoRefresh(300000); // 5 minutos
        */

        // Animación de entrada para tarjetas
        document.addEventListener('DOMContentLoaded', () => {
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.style.animation = 'fadeInUp 0.5s ease-out forwards';
                card.style.opacity = '0';
            });

            // Agregar estilo de animación
            const style = document.createElement('style');
            style.textContent = `
                @keyframes fadeInUp {
                    from {
                        opacity: 0;
                        transform: translateY(20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            `;
            document.head.appendChild(style);

            // Verificar si hay datos en el gráfico
            const chartElement = document.getElementById('chipsChart');
            if (chartElement) {
                const chartData = <?php echo json_encode($chartData); ?>;
                const total = chartData.reduce((a, b) => a + b, 0);

                if (total === 0) {
                    // Si no hay datos, mostrar mensaje
                    const chartContainer = chartElement.parentElement;
                    if (chartContainer.querySelector('.no-data')) {
                        chartContainer.innerHTML = `
                            <div class="no-data">
                                <i class="fas fa-chart-pie"></i>
                                <p>No hay chips registrados</p>
                                <button onclick="syncChips()" class="btn btn-primary btn-sm mt-2">
                                    <i class="fas fa-sync"></i> Sincronizar ahora
                                </button>
                            </div>
                        `;
                    }
                }
            }
        });

        // Manejar errores de gráfico
        window.addEventListener('error', function(e) {
            if (e.target.tagName === 'CANVAS' && e.target.id === 'chipsChart') {
                console.error('Error en gráfico:', e.error);
                const chartContainer = e.target.parentElement;
                chartContainer.innerHTML = `
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        Error al cargar el gráfico.
                        <button onclick="location.reload()" class="btn btn-sm btn-outline-warning ms-2">
                            Recargar
                        </button>
                    </div>
                `;
            }
        }, true);
    </script>
</body>
</html>