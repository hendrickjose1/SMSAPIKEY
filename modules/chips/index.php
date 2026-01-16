<?php
// panel-m2m/modules/chips/index.php - VERSIÓN COMPLETA CORREGIDA
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

// Proteger la página - requiere login
protectPage();

// Verificar permisos
if (!canPerformAction('view_chips')) {
    setFlash('danger', 'No tienes permisos para ver chips');
    redirect('/dashboard.php');
}

// Obtener parámetros de filtro
$filters = [
    'estado' => $_GET['estado'] ?? '',
    'operador' => $_GET['operador'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Obtener chips con filtros
$db = getDatabase();
$chips = $db->getAllChips($filters);

// Obtener operadores únicos para el filtro
$operadores = array_unique(array_column($chips, 'operador'));
$operadores = array_filter($operadores);

// Estados disponibles
$estados = ['activo', 'inactivo', 'suspendido', 'bloqueado'];

// Procesar acciones masivas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['selected_chips'])) {
    if (!canPerformAction('edit_chips')) {
        setFlash('danger', 'No tienes permisos para realizar esta acción');
        redirect('/modules/chips/index.php');
    }

    $action = $_POST['action'];
    $selectedChips = $_POST['selected_chips'];
    $reason = sanitize($_POST['reason'] ?? '');
    $userId = $_SESSION['user_id'];

    $successCount = 0;
    $errorCount = 0;

    foreach ($selectedChips as $chipId) {
        if ($db->updateChipStatus($chipId, $action, $userId, $reason)) {
            $successCount++;
        } else {
            $errorCount++;
        }
    }

    if ($successCount > 0) {
        setFlash('success', "✅ {$successCount} chip(s) {$action} correctamente");
    }
    if ($errorCount > 0) {
        setFlash('warning', "⚠️ {$errorCount} chip(s) no pudieron ser procesados");
    }

    logAction("ACCIÓN MASIVA EN CHIPS", "Acción: {$action} - Chips: " . count($selectedChips));
    redirect('/modules/chips/index.php');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Chips - <?php echo APP_NAME; ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">

    <style>
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .chip-card {
            transition: transform 0.3s, box-shadow 0.3s;
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }

        .chip-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .chip-status {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-activo { background: #d1fae5; color: #065f46; }
        .status-inactivo { background: #fef3c7; color: #92400e; }
        .status-suspendido { background: #e0e7ff; color: #3730a3; }
        .status-bloqueado { background: #fee2e2; color: #991b1b; }

        .consumo-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
            margin: 10px 0;
        }

        .consumo-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.5s ease;
        }

        .consumo-bajo { background: #10b981; }
        .consumo-medio { background: #f59e0b; }
        .consumo-alto { background: #ef4444; }

        .action-btn {
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .stat-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #666;
            margin-top: 5px;
        }

        .table-chip-id {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: #333;
        }

        .btn-group-actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .bulk-actions-bar {
            position: fixed;
            bottom: 0;
            left: 250px;
            right: 0;
            background: white;
            padding: 15px 30px;
            box-shadow: 0 -5px 20px rgba(0,0,0,0.1);
            display: none;
            z-index: 1000;
        }

        @media (max-width: 768px) {
            .bulk-actions-bar {
                left: 70px;
            }
        }

        .selected-count {
            background: #667eea;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="flash-container">
            <?php displayFlash(); ?>
        </div>

        <!-- Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-sim-card"></i> Gestión de Chips</h1>
                    <p class="mb-0">Administra y monitorea todos los chips del sistema</p>
                </div>
                <div>
                    <?php if (canPerformAction('sync_chips')): ?>
                    <button onclick="syncChips()" class="btn btn-light">
                        <i class="fas fa-sync"></i> Sincronizar con M2M
                    </button>
                    <?php endif; ?>
                    <?php if (canPerformAction('edit_chips')): ?>
                    <a href="?export=excel" class="btn btn-light">
                        <i class="fas fa-file-excel"></i> Exportar Excel
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filter-card">
            <form method="GET" id="filterForm" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Buscar Chip</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text"
                               class="form-control"
                               name="search"
                               placeholder="Buscar por ID o número..."
                               value="<?php echo htmlspecialchars($filters['search']); ?>">
                    </div>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Estado</label>
                    <select class="form-select" name="estado">
                        <option value="">Todos los estados</option>
                        <?php foreach ($estados as $estado): ?>
                        <option value="<?php echo $estado; ?>"
                            <?php echo ($filters['estado'] === $estado) ? 'selected' : ''; ?>>
                            <?php echo ucfirst($estado); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Operador</label>
                    <select class="form-select" name="operador">
                        <option value="">Todos los operadores</option>
                        <?php foreach ($operadores as $operador): ?>
                        <option value="<?php echo htmlspecialchars($operador); ?>"
                            <?php echo ($filters['operador'] === $operador) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($operador); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i> Filtrar
                    </button>
                </div>
            </form>
        </div>

        <!-- Resumen de estadísticas -->
        <div class="stats-summary">
            <?php
            $stats = $db->getChipStats();
            foreach ($stats['por_estado'] as $estado):
                $bgClass = '';
                switch ($estado['estado']) {
                    case 'activo': $bgClass = 'bg-success text-white'; break;
                    case 'inactivo': $bgClass = 'bg-warning'; break;
                    case 'suspendido': $bgClass = 'bg-info text-white'; break;
                    case 'bloqueado': $bgClass = 'bg-danger text-white'; break;
                }
            ?>
            <div class="stat-item <?php echo $bgClass; ?>">
                <div class="stat-number"><?php echo $estado['cantidad']; ?></div>
                <div class="stat-label"><?php echo ucfirst($estado['estado']); ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Tabla de chips -->
        <div class="card chip-card">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-list"></i> Listado de Chips
                    <span class="badge bg-primary ms-2"><?php echo count($chips); ?></span>
                </h5>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="selectAll">
                    <label class="form-check-label" for="selectAll">
                        Seleccionar todos
                    </label>
                </div>
            </div>

            <div class="card-body p-0">
                <?php if (empty($chips)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5>No se encontraron chips</h5>
                    <p class="text-muted">Intenta cambiar los filtros de búsqueda</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="chipsTable">
                        <thead class="table-light">
                            <tr>
                                <th width="50" class="text-center">#</th>
                                <th>Chip ID</th>
                                <th>Número</th>
                                <th>Operador</th>
                                <th>Estado</th>
                                <th>Consumo</th>
                                <th>Última Sincronización</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($chips as $index => $chip):
                                // Calcular porcentaje de consumo
                                $consumoPorcentaje = ($chip['limite_mb'] > 0) ?
                                    ($chip['consumo_mb'] / $chip['limite_mb']) * 100 : 0;

                                // Determinar clase de consumo
                                $consumoClass = 'consumo-bajo';
                                if ($consumoPorcentaje > 70) {
                                    $consumoClass = 'consumo-alto';
                                } elseif ($consumoPorcentaje > 40) {
                                    $consumoClass = 'consumo-medio';
                                }
                            ?>
                            <tr data-chip-id="<?php echo $chip['id']; ?>">
                                <td class="text-center">
                                    <input type="checkbox"
                                           class="form-check-input chip-checkbox"
                                           value="<?php echo $chip['id']; ?>">
                                </td>
                                <td>
                                    <span class="table-chip-id"><?php echo htmlspecialchars($chip['chip_id']); ?></span>
                                </td>
                                <td>
                                    <?php if ($chip['numero_telefono']): ?>
                                    <i class="fas fa-phone text-muted me-2"></i>
                                    <?php echo htmlspecialchars($chip['numero_telefono']); ?>
                                    <?php else: ?>
                                    <span class="text-muted">No asignado</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($chip['operador'] ?? 'N/A'); ?>
                                </td>
                                <td>
                                    <span class="chip-status status-<?php echo $chip['estado']; ?>">
                                        <?php echo ucfirst($chip['estado']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div style="width: 100px; margin-right: 10px;">
                                            <div class="consumo-bar">
                                                <div class="consumo-fill <?php echo $consumoClass; ?>"
                                                     style="width: <?php echo min($consumoPorcentaje, 100); ?>%">
                                                </div>
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo number_format($chip['consumo_mb'], 1); ?> MB
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo $chip['ultima_sincronizacion'] ?? 'Nunca'; ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group-actions">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-info"
                                                onclick="viewChipDetails(<?php echo $chip['id']; ?>)"
                                                title="Ver detalles">
                                            <i class="fas fa-eye"></i>
                                        </button>

                                        <?php if (canPerformAction('activate_chips') && $chip['estado'] !== 'activo'): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-success"
                                                onclick="changeChipStatus(<?php echo $chip['id']; ?>, 'activar')"
                                                title="Activar chip">
                                            <i class="fas fa-play"></i>
                                        </button>
                                        <?php endif; ?>

                                        <?php if (canPerformAction('deactivate_chips') && $chip['estado'] === 'activo'): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                onclick="changeChipStatus(<?php echo $chip['id']; ?>, 'desactivar')"
                                                title="Desactivar chip">
                                            <i class="fas fa-stop"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <div class="card-footer bg-white border-0">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted">
                            Mostrando <?php echo count($chips); ?> chip(s)
                        </small>
                    </div>
                    <div>
                        <?php if (canPerformAction('edit_chips')): ?>
                        <a href="editar.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Agregar Chip Manual
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Barra de acciones masivas -->
    <div class="bulk-actions-bar" id="bulkActionsBar">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <span class="selected-count" id="selectedCount">0</span>
                <span>chips seleccionados</span>
            </div>
            <div class="d-flex gap-2">
                <select class="form-select form-select-sm" style="width: auto;" id="bulkAction">
                    <option value="">Acción masiva...</option>
                    <option value="activar">Activar seleccionados</option>
                    <option value="desactivar">Desactivar seleccionados</option>
                    <option value="suspendido">Suspender seleccionados</option>
                    <option value="bloqueado">Bloquear seleccionados</option>
                </select>

                <input type="text"
                       class="form-control form-control-sm"
                       id="bulkReason"
                       placeholder="Motivo (opcional)"
                       style="width: 200px;">

                <button type="button"
                        class="btn btn-primary btn-sm"
                        onclick="performBulkAction()">
                    Aplicar
                </button>

                <button type="button"
                        class="btn btn-outline-secondary btn-sm"
                        onclick="clearSelection()">
                    Limpiar selección
                </button>
            </div>
        </div>
    </div>

    <!-- Modal para detalles del chip -->
    <div class="modal fade" id="chipDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles del Chip</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="chipDetailsContent">
                    <!-- Los detalles se cargarán aquí -->
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery (para DataTables) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

    <script>
        // Inicializar DataTable
        $(document).ready(function() {
            $('#chipsTable').DataTable({
                pageLength: 25,
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json'
                },
                order: [[1, 'desc']]
            });
        });

        // Control de selección masiva
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.chip-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateBulkActionsBar();
        });

        document.querySelectorAll('.chip-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', updateBulkActionsBar);
        });

        function updateBulkActionsBar() {
            const selected = document.querySelectorAll('.chip-checkbox:checked');
            const selectedCount = selected.length;
            const bar = document.getElementById('bulkActionsBar');

            if (selectedCount > 0) {
                bar.style.display = 'block';
                document.getElementById('selectedCount').textContent = selectedCount;

                // Ajustar margen del contenido principal
                document.querySelector('.main-content').style.marginBottom = '70px';
            } else {
                bar.style.display = 'none';
                document.querySelector('.main-content').style.marginBottom = '0';
            }
        }

        function clearSelection() {
            document.querySelectorAll('.chip-checkbox').forEach(checkbox => {
                checkbox.checked = false;
            });
            document.getElementById('selectAll').checked = false;
            updateBulkActionsBar();
        }

        function performBulkAction() {
            const action = document.getElementById('bulkAction').value;
            const reason = document.getElementById('bulkReason').value;

            if (!action) {
                alert('Por favor selecciona una acción');
                return;
            }

            const selectedChips = [];
            document.querySelectorAll('.chip-checkbox:checked').forEach(checkbox => {
                selectedChips.push(checkbox.value);
            });

            if (selectedChips.length === 0) {
                alert('Por favor selecciona al menos un chip');
                return;
            }

            if (!confirm(`¿Estás seguro de ${action} ${selectedChips.length} chip(s)?`)) {
                return;
            }

            // Crear formulario para enviar datos
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = action;
            form.appendChild(actionInput);

            const reasonInput = document.createElement('input');
            reasonInput.type = 'hidden';
            reasonInput.name = 'reason';
            reasonInput.value = reason;
            form.appendChild(reasonInput);

            selectedChips.forEach(chipId => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_chips[]';
                input.value = chipId;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        }

        async function viewChipDetails(chipId) {
            try {
                const response = await fetch(`detalles.php?id=${chipId}`);
                const content = await response.text();

                document.getElementById('chipDetailsContent').innerHTML = content;
                const modal = new bootstrap.Modal(document.getElementById('chipDetailsModal'));
                modal.show();
            } catch (error) {
                alert('Error al cargar detalles: ' + error.message);
            }
        }

        /**
         * Cambiar estado de un chip
         */
        function changeChipStatus(chipId, action) {
            const reason = prompt(`Ingresa el motivo para ${action} el chip:`, '');

            if (reason === null) return; // Usuario canceló

            performStatusChange(chipId, action, reason);
        }

        /**
         * Función changeStatus (para compatibilidad con detalles.php)
         */
        function changeStatus(chipId, action) {
            changeChipStatus(chipId, action);
        }

        /**
         * Realizar cambio de estado
         */
        function performStatusChange(chipId, action, reason) {
            fetch('acciones.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    chip_id: chipId,
                    action: action,
                    reason: reason
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ Estado actualizado correctamente');
                    location.reload();
                } else {
                    alert('❌ Error: ' + data.error);
                }
            })
            .catch(error => {
                alert('❌ Error de conexión: ' + error.message);
            });
        }

        async function syncChips() {
            if (!confirm('¿Sincronizar chips con M2M Center?')) return;

            const response = await fetch('../../modules/api/sync.php', {
                method: 'POST'
            });

            const result = await response.json();

            if (result.success) {
                alert(`✅ Sincronización completada\nChips actualizados: ${result.updated}\nChips nuevos: ${result.created}`);
                location.reload();
            } else {
                alert('❌ Error: ' + result.error);
            }
        }
    </script>
</body>
</html>