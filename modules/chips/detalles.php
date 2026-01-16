<?php
// /home/hentech.cl/m2m.hentech.cl/modules/chips/detalles.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

// Solo aceptar peticiones GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    die('Método no permitido');
}

// Obtener ID del chip
$chipId = $_GET['id'] ?? 0;
if (!$chipId) {
    die('ID de chip no especificado');
}

// Obtener información del chip
$db = getDatabase();
$chip = $db->getChipById($chipId);

if (!$chip) {
    die('Chip no encontrado');
}

// Obtener historial de acciones para este chip
$pdo = $db->getConnection();
$stmt = $pdo->prepare("
    SELECT a.*, u.nombre as usuario_nombre,
           DATE_FORMAT(a.created_at, '%d/%m/%Y %H:%i') as fecha_formato
    FROM acciones_chips a
    JOIN usuarios u ON a.usuario_id = u.id
    WHERE a.chip_id = ?
    ORDER BY a.created_at DESC
    LIMIT 10
");
$stmt->execute([$chipId]);
$historial = $stmt->fetchAll();

// Calcular porcentaje de consumo
$consumoPorcentaje = ($chip['limite_mb'] > 0) ?
    ($chip['consumo_mb'] / $chip['limite_mb']) * 100 : 0;

// Determinar clase de estado
$estadoClass = '';
switch ($chip['estado']) {
    case 'activo': $estadoClass = 'bg-success'; break;
    case 'inactivo': $estadoClass = 'bg-warning'; break;
    case 'suspendido': $estadoClass = 'bg-info'; break;
    case 'bloqueado': $estadoClass = 'bg-danger'; break;
}

// Determinar clase de consumo
$consumoClass = 'bg-success';
if ($consumoPorcentaje > 70) {
    $consumoClass = 'bg-danger';
} elseif ($consumoPorcentaje > 40) {
    $consumoClass = 'bg-warning';
}
?>

<div class="row">
    <!-- Información principal -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-info-circle"></i> Información del Chip
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted small">Chip ID</label>
                        <p class="h5"><?php echo htmlspecialchars($chip['chip_id']); ?></p>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted small">Número de Teléfono</label>
                        <p class="h5">
                            <?php if ($chip['numero_telefono']): ?>
                            <i class="fas fa-phone text-primary"></i>
                            <?php echo htmlspecialchars($chip['numero_telefono']); ?>
                            <?php else: ?>
                            <span class="text-muted">No asignado</span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted small">Estado</label>
                        <p>
                            <span class="badge <?php echo $estadoClass; ?> px-3 py-2">
                                <?php echo ucfirst($chip['estado']); ?>
                            </span>
                        </p>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted small">Operador</label>
                        <p class="h6"><?php echo htmlspecialchars($chip['operador'] ?? 'N/A'); ?></p>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted small">Plan</label>
                        <p class="h6"><?php echo htmlspecialchars($chip['plan'] ?? 'No especificado'); ?></p>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted small">Fecha Activación</label>
                        <p class="h6"><?php echo $chip['fecha_activacion'] ? date('d/m/Y', strtotime($chip['fecha_activacion'])) : 'No activado'; ?></p>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted small">Asignado a</label>
                        <p class="h6">
                            <?php if ($chip['usuario_nombre']): ?>
                            <i class="fas fa-user text-primary"></i>
                            <?php echo htmlspecialchars($chip['usuario_nombre']); ?>
                            <?php else: ?>
                            <span class="text-muted">No asignado</span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted small">Última Sincronización</label>
                        <p class="h6">
                            <?php if ($chip['last_sync']): ?>
                            <i class="fas fa-sync text-primary"></i>
                            <?php echo date('d/m/Y H:i', strtotime($chip['last_sync'])); ?>
                            <?php else: ?>
                            <span class="text-muted">Nunca sincronizado</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Historial de acciones -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">
                    <i class="fas fa-history"></i> Historial de Acciones
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($historial)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-inbox fa-2x mb-3"></i>
                        <p>No hay historial de acciones</p>
                    </div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($historial as $accion):
                            $icon = 'fa-info-circle';
                            $color = 'text-info';

                            if (strpos($accion['accion'], 'activ') !== false) {
                                $icon = 'fa-play-circle';
                                $color = 'text-success';
                            } elseif (strpos($accion['accion'], 'desactiv') !== false) {
                                $icon = 'fa-stop-circle';
                                $color = 'text-danger';
                            }
                        ?>
                        <div class="timeline-item mb-3">
                            <div class="d-flex">
                                <div class="timeline-icon me-3">
                                    <i class="fas <?php echo $icon; ?> fa-lg <?php echo $color; ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1">
                                        <?php echo htmlspecialchars($accion['usuario_nombre']); ?>
                                        <small class="text-muted ms-2">
                                            <?php echo $accion['fecha_formato']; ?>
                                        </small>
                                    </h6>
                                    <p class="mb-1">
                                        <strong><?php echo ucfirst($accion['accion']); ?></strong>
                                        <?php if ($accion['motivo']): ?>
                                        - <?php echo htmlspecialchars($accion['motivo']); ?>
                                        <?php endif; ?>
                                    </p>
                                    <?php if ($accion['datos_anteriores']):
                                        $datosAnteriores = json_decode($accion['datos_anteriores'], true);
                                        if ($datosAnteriores && isset($datosAnteriores['estado'])): ?>
                                    <small class="text-muted">
                                        Estado anterior: <?php echo ucfirst($datosAnteriores['estado']); ?>
                                    </small>
                                    <?php endif; endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Consumo y acciones -->
    <div class="col-md-4">
        <!-- Consumo -->
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="fas fa-chart-line"></i> Consumo de Datos
                </h5>
            </div>
            <div class="card-body text-center">
                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Consumo actual</span>
                        <strong><?php echo number_format($chip['consumo_mb'], 1); ?> MB</strong>
                    </div>
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar <?php echo $consumoClass; ?> progress-bar-striped progress-bar-animated"
                             role="progressbar"
                             style="width: <?php echo min($consumoPorcentaje, 100); ?>%"
                             aria-valuenow="<?php echo $consumoPorcentaje; ?>"
                             aria-valuemin="0"
                             aria-valuemax="100">
                            <?php echo round($consumoPorcentaje); ?>%
                        </div>
                    </div>
                    <div class="mt-2 text-muted small">
                        Límite: <?php echo number_format($chip['limite_mb'], 1); ?> MB
                    </div>
                </div>

                <?php if ($consumoPorcentaje > 80): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Alerta:</strong> Consumo cercano al límite
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Acciones rápidas -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-bolt"></i> Acciones Rápidas
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <?php if (canPerformAction('activate_chips') && $chip['estado'] !== 'activo'): ?>
                    <button type="button"
                            class="btn btn-success"
                            onclick="changeStatus(<?php echo $chip['id']; ?>, 'activar')">
                        <i class="fas fa-play"></i> Activar Chip
                    </button>
                    <?php endif; ?>

                    <?php if (canPerformAction('deactivate_chips') && $chip['estado'] === 'activo'): ?>
                    <button type="button"
                            class="btn btn-danger"
                            onclick="changeStatus(<?php echo $chip['id']; ?>, 'desactivar')">
                        <i class="fas fa-stop"></i> Desactivar Chip
                    </button>
                    <?php endif; ?>

                    <?php if (canPerformAction('edit_chips')): ?>
                    <button type="button"
                            class="btn btn-warning"
                            onclick="changeStatus(<?php echo $chip['id']; ?>, 'suspendido')">
                        <i class="fas fa-pause"></i> Suspender
                    </button>

                    <button type="button"
                            class="btn btn-dark"
                            onclick="changeStatus(<?php echo $chip['id']; ?>, 'bloqueado')">
                        <i class="fas fa-ban"></i> Bloquear
                    </button>
                    <?php endif; ?>

                    <a href="?export=chip&id=<?php echo $chip['id']; ?>"
                       class="btn btn-info">
                        <i class="fas fa-file-export"></i> Exportar Datos
                    </a>
                </div>

                <!-- Formulario para cambiar estado -->
                <div class="mt-3">
                    <label class="form-label">Cambiar estado manualmente:</label>
                    <select class="form-select mb-2" id="newStatus">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                        <option value="suspendido">Suspendido</option>
                        <option value="bloqueado">Bloqueado</option>
                    </select>
                    <input type="text"
                           class="form-control mb-2"
                           id="statusReason"
                           placeholder="Motivo del cambio">
                    <button type="button"
                            class="btn btn-primary w-100"
                            onclick="changeStatusManual(<?php echo $chip['id']; ?>)">
                        <i class="fas fa-sync"></i> Cambiar Estado
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .timeline-item {
        border-left: 3px solid #dee2e6;
        padding-left: 15px;
    }

    .timeline-item:last-child {
        margin-bottom: 0 !important;
    }

    .progress-bar-animated {
        animation: progress-bar-stripes 1s linear infinite;
    }

    @keyframes progress-bar-stripes {
        from { background-position: 1rem 0; }
        to { background-position: 0 0; }
    }
</style>

<script>
    function changeStatus(chipId, action) {
        const reason = prompt(`Ingresa el motivo para ${action} el chip:`, '');
        if (reason === null) return;

        performStatusChange(chipId, action, reason);
    }

    function changeStatusManual(chipId) {
        const newStatus = document.getElementById('newStatus').value;
        const reason = document.getElementById('statusReason').value;

        if (!reason.trim()) {
            alert('Por favor ingresa un motivo para el cambio');
            return;
        }

        if (!confirm(`¿Cambiar estado a "${newStatus}"?`)) {
            return;
        }

        performStatusChange(chipId, newStatus, reason);
    }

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
                // Cerrar modal y recargar página principal
                const modal = bootstrap.Modal.getInstance(document.getElementById('chipDetailsModal'));
                modal.hide();
                location.reload();
            } else {
                alert('❌ Error: ' + data.error);
            }
        })
        .catch(error => {
            alert('❌ Error de conexión: ' + error.message);
        });
    }
</script>



<script>:

function changeStatus(chipId, action) {
    const reason = prompt(`Ingresa el motivo para ${action} el chip:`, '');
    if (reason === null) return;

    performStatusChange(chipId, action, reason);
}

function changeStatusManual(chipId) {
    const newStatus = document.getElementById('newStatus').value;
    const reason = document.getElementById('statusReason').value;

    if (!reason.trim()) {
        alert('Por favor ingresa un motivo para el cambio');
        return;
    }

    if (!confirm(`¿Cambiar estado a "${newStatus}"?`)) {
        return;
    }

    performStatusChange(chipId, newStatus, reason);
}

function performStatusChange(chipId, action, reason) {
    fetch('../chips/acciones.php', {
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
            // Cerrar modal y recargar página principal
            const modal = bootstrap.Modal.getInstance(document.getElementById('chipDetailsModal'));
            if (modal) modal.hide();
            location.reload();
        } else {
            alert('❌ Error: ' + data.error);
        }
    })
    .catch(error => {
        alert('❌ Error de conexión: ' + error.message);
    });
}