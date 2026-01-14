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

$pageTitle = "Dashboard";
require_once 'includes/header.php';
?>

    <!-- Main Content -->
    <div class="main-content">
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

<?php
$extraJs = '
    <script>
        // Gráfico de distribución de chips - VERSIÓN CORREGIDA
        ' . (!empty($chartData) && array_sum($chartData) > 0 ? '
        document.addEventListener(\'DOMContentLoaded\', function() {
            const ctx = document.getElementById(\'chipsChart\');
            if (!ctx) return;

            if (window.chipsChartInstance && typeof window.chipsChartInstance.destroy === \'function\') {
                window.chipsChartInstance.destroy();
            }

            const chartData = {
                labels: ' . json_encode($chartLabels) . ',
                datasets: [{
                    data: ' . json_encode($chartData) . ',
                    backgroundColor: [
                        \'#10b981\', \'#f59e0b\', \'#ef4444\', \'#8b5cf6\', \'#3b82f6\'
                    ],
                    borderWidth: 2,
                    borderColor: \'#fff\',
                    hoverOffset: 15
                }]
            };

            window.chipsChartInstance = new Chart(ctx, {
                type: \'doughnut\',
                data: chartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: \'bottom\',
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
                                    const label = context.label || \'\';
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
                        easing: \'easeOutQuart\'
                    },
                    cutout: \'65%\'
                }
            });
        });
        ' : '') . '

        async function syncChips() {
            // ... (resto del código JS)
        }
    </script>
';
require_once 'includes/footer.php';
?>
