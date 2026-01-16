<?php
// /home/hentech.cl/m2m.hentech.cl/modules/chips/editar.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

// Proteger la página - requiere permisos
protectPage();
if (!canPerformAction('edit_chips')) {
    setFlash('danger', 'No tienes permisos para editar chips');
    redirect('index.php');
}

// Variables
$isEdit = isset($_GET['id']);
$chipId = $isEdit ? intval($_GET['id']) : 0;
$chip = null;
$errors = [];
$success = false;

// Obtener datos del chip si es edición
if ($isEdit && $chipId > 0) {
    $db = getDatabase();
    $chip = $db->getChipById($chipId);

    if (!$chip) {
        setFlash('danger', 'Chip no encontrado');
        redirect('index.php');
    }
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar datos
    $data = [
        'chip_id' => trim($_POST['chip_id'] ?? ''),
        'numero_telefono' => trim($_POST['numero_telefono'] ?? ''),
        'estado' => $_POST['estado'] ?? 'inactivo',
        'operador' => trim($_POST['operador'] ?? ''),
        'plan' => trim($_POST['plan'] ?? ''),
        'consumo_mb' => floatval($_POST['consumo_mb'] ?? 0),
        'limite_mb' => floatval($_POST['limite_mb'] ?? 1024),
        'fecha_activacion' => $_POST['fecha_activacion'] ?: null,
        'usuario_id' => $_POST['usuario_id'] ?: null
    ];

    // Validaciones
    if (empty($data['chip_id'])) {
        $errors[] = 'El Chip ID es requerido';
    }

    if ($data['consumo_mb'] < 0) {
        $errors[] = 'El consumo no puede ser negativo';
    }

    if ($data['limite_mb'] <= 0) {
        $errors[] = 'El límite debe ser mayor a 0';
    }

    if ($data['consumo_mb'] > $data['limite_mb']) {
        $errors[] = 'El consumo no puede superar el límite';
    }

    // Si no hay errores, guardar
    if (empty($errors)) {
        $db = getDatabase();
        $pdo = $db->getConnection();

        try {
            if ($isEdit) {
                // Actualizar chip existente
                $stmt = $pdo->prepare("
                    UPDATE chips
                    SET chip_id = ?,
                        numero_telefono = ?,
                        estado = ?,
                        operador = ?,
                        plan = ?,
                        consumo_mb = ?,
                        limite_mb = ?,
                        fecha_activacion = ?,
                        usuario_id = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");

                $result = $stmt->execute([
                    $data['chip_id'],
                    $data['numero_telefono'],
                    $data['estado'],
                    $data['operador'],
                    $data['plan'],
                    $data['consumo_mb'],
                    $data['limite_mb'],
                    $data['fecha_activacion'],
                    $data['usuario_id'],
                    $chipId
                ]);

                $action = 'actualizado';
            } else {
                // Insertar nuevo chip
                $stmt = $pdo->prepare("
                    INSERT INTO chips (
                        chip_id,
                        numero_telefono,
                        estado,
                        operador,
                        plan,
                        consumo_mb,
                        limite_mb,
                        fecha_activacion,
                        usuario_id,
                        created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");

                $result = $stmt->execute([
                    $data['chip_id'],
                    $data['numero_telefono'],
                    $data['estado'],
                    $data['operador'],
                    $data['plan'],
                    $data['consumo_mb'],
                    $data['limite_mb'],
                    $data['fecha_activacion'],
                    $data['usuario_id']
                ]);

                $chipId = $pdo->lastInsertId();
                $action = 'creado';
            }

            if ($result) {
                // Registrar acción
                logAction("CHIP {$action}",
                    "Chip ID: {$data['chip_id']} - Estado: {$data['estado']}");

                setFlash('success', "✅ Chip {$action} correctamente");
                redirect('index.php');
            } else {
                $errors[] = 'Error al guardar el chip';
            }

        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Violación de unicidad
                $errors[] = 'El Chip ID ya existe en el sistema';
            } else {
                $errors[] = 'Error de base de datos: ' . $e->getMessage();
                logError("Error al guardar chip: " . $e->getMessage());
            }
        }
    }
}

// Obtener usuarios para asignación
$db = getDatabase();
$pdo = $db->getConnection();
$stmt = $pdo->query("SELECT id, nombre, email FROM usuarios WHERE activo = 1 ORDER BY nombre");
$usuarios = $stmt->fetchAll();

// Operadores disponibles
$operadores = ['Movistar', 'Claro', 'Entel', 'Wom', 'VTR', 'Virgin Mobile', 'Telsur'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isEdit ? 'Editar' : 'Agregar'; ?> Chip - <?php echo APP_NAME; ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .form-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            text-align: center;
        }

        .form-body {
            padding: 30px;
        }

        .form-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 4px solid #667eea;
        }

        .form-section h5 {
            color: #667eea;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .required::after {
            content: ' *';
            color: #dc3545;
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: transform 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            color: white;
        }

        .consumo-preview {
            background: #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
        }

        .consumo-bar-preview {
            height: 10px;
            background: #dee2e6;
            border-radius: 5px;
            overflow: hidden;
            margin: 10px 0;
        }

        .consumo-fill-preview {
            height: 100%;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="container py-4">
            <div class="form-container">
                <!-- Header -->
                <div class="form-header">
                    <h2>
                        <i class="fas fa-sim-card"></i>
                        <?php echo $isEdit ? 'Editar Chip' : 'Agregar Nuevo Chip'; ?>
                    </h2>
                    <p class="mb-0">
                        <?php echo $isEdit ?
                            'Modifica la información del chip existente' :
                            'Agrega un nuevo chip al sistema manualmente'; ?>
                    </p>
                </div>

                <!-- Mensajes de error -->
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger m-3">
                    <h5><i class="fas fa-exclamation-triangle"></i> Errores:</h5>
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- Formulario -->
                <form method="POST" class="form-body" id="chipForm">
                    <!-- Información básica -->
                    <div class="form-section">
                        <h5><i class="fas fa-info-circle"></i> Información Básica</h5>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="chip_id" class="form-label required">Chip ID</label>
                                <input type="text"
                                       class="form-control"
                                       id="chip_id"
                                       name="chip_id"
                                       value="<?php echo htmlspecialchars($chip['chip_id'] ?? ''); ?>"
                                       required
                                       placeholder="Ej: CHP-001234">
                                <div class="form-text">Identificador único del chip</div>
                            </div>

                            <div class="col-md-6">
                                <label for="numero_telefono" class="form-label">Número de Teléfono</label>
                                <input type="text"
                                       class="form-control"
                                       id="numero_telefono"
                                       name="numero_telefono"
                                       value="<?php echo htmlspecialchars($chip['numero_telefono'] ?? ''); ?>"
                                       placeholder="Ej: +56912345678">
                            </div>

                            <div class="col-md-6">
                                <label for="operador" class="form-label">Operador</label>
                                <select class="form-select" id="operador" name="operador">
                                    <option value="">Seleccionar operador...</option>
                                    <?php foreach ($operadores as $operador): ?>
                                    <option value="<?php echo $operador; ?>"
                                        <?php echo ($chip['operador'] ?? '') === $operador ? 'selected' : ''; ?>>
                                        <?php echo $operador; ?>
                                    </option>
                                    <?php endforeach; ?>
                                    <option value="otro">Otro...</option>
                                </select>

                                <input type="text"
                                       class="form-control mt-2"
                                       id="operador_otro"
                                       name="operador_otro"
                                       placeholder="Especificar otro operador"
                                       style="display: none;">
                            </div>

                            <div class="col-md-6">
                                <label for="plan" class="form-label">Plan</label>
                                <input type="text"
                                       class="form-control"
                                       id="plan"
                                       name="plan"
                                       value="<?php echo htmlspecialchars($chip['plan'] ?? ''); ?>"
                                       placeholder="Ej: Plan 5GB mensual">
                            </div>
                        </div>
                    </div>

                    <!-- Estado y consumo -->
                    <div class="form-section">
                        <h5><i class="fas fa-chart-line"></i> Estado y Consumo</h5>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="estado" class="form-label required">Estado</label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="activo" <?php echo ($chip['estado'] ?? '') === 'activo' ? 'selected' : ''; ?>>Activo</option>
                                    <option value="inactivo" <?php echo ($chip['estado'] ?? '') === 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                                    <option value="suspendido" <?php echo ($chip['estado'] ?? '') === 'suspendido' ? 'selected' : ''; ?>>Suspendido</option>
                                    <option value="bloqueado" <?php echo ($chip['estado'] ?? '') === 'bloqueado' ? 'selected' : ''; ?>>Bloqueado</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="fecha_activacion" class="form-label">Fecha de Activación</label>
                                <input type="date"
                                       class="form-control"
                                       id="fecha_activacion"
                                       name="fecha_activacion"
                                       value="<?php echo $chip['fecha_activacion'] ?? ''; ?>">
                            </div>

                            <div class="col-md-6">
                                <label for="consumo_mb" class="form-label">Consumo (MB)</label>
                                <div class="input-group">
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           class="form-control"
                                           id="consumo_mb"
                                           name="consumo_mb"
                                           value="<?php echo $chip['consumo_mb'] ?? 0; ?>">
                                    <span class="input-group-text">MB</span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="limite_mb" class="form-label">Límite (MB)</label>
                                <div class="input-group">
                                    <input type="number"
                                           step="0.01"
                                           min="1"
                                           class="form-control"
                                           id="limite_mb"
                                           name="limite_mb"
                                           value="<?php echo $chip['limite_mb'] ?? 1024; ?>">
                                    <span class="input-group-text">MB</span>
                                </div>
                            </div>

                            <!-- Preview del consumo -->
                            <div class="col-12">
                                <div class="consumo-preview">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Vista previa de consumo:</span>
                                        <span id="consumoPreviewText">0% (0/0 MB)</span>
                                    </div>
                                    <div class="consumo-bar-preview">
                                        <div class="consumo-fill-preview" id="consumoFillPreview"></div>
                                    </div>
                                    <div class="text-muted small">
                                        <span id="consumoActualText">0 MB</span> de
                                        <span id="limiteActualText">0 MB</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Asignación -->
                    <div class="form-section">
                        <h5><i class="fas fa-user"></i> Asignación</h5>

                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="usuario_id" class="form-label">Asignar a Usuario</label>
                                <select class="form-select" id="usuario_id" name="usuario_id">
                                    <option value="">No asignar</option>
                                    <?php foreach ($usuarios as $usuario): ?>
                                    <option value="<?php echo $usuario['id']; ?>"
                                        <?php echo ($chip['usuario_id'] ?? '') == $usuario['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($usuario['nombre']); ?>
                                        (<?php echo htmlspecialchars($usuario['email']); ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Opcional: asignar el chip a un usuario específico</div>
                            </div>
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="d-flex justify-content-between pt-3">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver al listado
                        </a>

                        <button type="submit" class="btn btn-submit">
                            <i class="fas fa-save"></i>
                            <?php echo $isEdit ? 'Actualizar Chip' : 'Guardar Chip'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Control del campo "Otro operador"
        document.getElementById('operador').addEventListener('change', function() {
            const otroInput = document.getElementById('operador_otro');
            if (this.value === 'otro') {
                otroInput.style.display = 'block';
                otroInput.required = true;
            } else {
                otroInput.style.display = 'none';
                otroInput.required = false;
            }
        });

        // Vista previa del consumo
        function updateConsumoPreview() {
            const consumo = parseFloat(document.getElementById('consumo_mb').value) || 0;
            const limite = parseFloat(document.getElementById('limite_mb').value) || 1;
            const porcentaje = Math.min((consumo / limite) * 100, 100);

            // Actualizar texto
            document.getElementById('consumoPreviewText').textContent =
                `${Math.round(porcentaje)}% (${consumo.toFixed(1)}/${limite.toFixed(1)} MB)`;

            document.getElementById('consumoActualText').textContent =
                `${consumo.toFixed(1)} MB`;

            document.getElementById('limiteActualText').textContent =
                `${limite.toFixed(1)} MB`;

            // Actualizar barra
            const fill = document.getElementById('consumoFillPreview');
            fill.style.width = `${porcentaje}%`;

            // Cambiar color según porcentaje
            if (porcentaje > 70) {
                fill.style.background = '#dc3545';
            } else if (porcentaje > 40) {
                fill.style.background = '#ffc107';
            } else {
                fill.style.background = '#28a745';
            }
        }

        // Escuchar cambios en consumo y límite
        document.getElementById('consumo_mb').addEventListener('input', updateConsumoPreview);
        document.getElementById('limite_mb').addEventListener('input', updateConsumoPreview);

        // Inicializar vista previa
        document.addEventListener('DOMContentLoaded', function() {
            updateConsumoPreview();

            // Inicializar campo "Otro operador" si es necesario
            if (document.getElementById('operador').value === 'otro') {
                document.getElementById('operador_otro').style.display = 'block';
            }
        });

        // Validación del formulario
        document.getElementById('chipForm').addEventListener('submit', function(e) {
            const chipId = document.getElementById('chip_id').value.trim();
            const consumo = parseFloat(document.getElementById('consumo_mb').value);
            const limite = parseFloat(document.getElementById('limite_mb').value);

            if (!chipId) {
                e.preventDefault();
                alert('El Chip ID es requerido');
                document.getElementById('chip_id').focus();
                return;
            }

            if (consumo < 0) {
                e.preventDefault();
                alert('El consumo no puede ser negativo');
                document.getElementById('consumo_mb').focus();
                return;
            }

            if (limite <= 0) {
                e.preventDefault();
                alert('El límite debe ser mayor a 0');
                document.getElementById('limite_mb').focus();
                return;
            }

            if (consumo > limite) {
                e.preventDefault();
                alert('El consumo no puede superar el límite');
                document.getElementById('consumo_mb').focus();
                return;
            }

            // Si hay "Otro operador" seleccionado, copiar el valor
            const operadorSelect = document.getElementById('operador');
            if (operadorSelect.value === 'otro') {
                const otroInput = document.getElementById('operador_otro');
                if (otroInput.value.trim()) {
                    // Crear input hidden con el valor
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'operador';
                    hiddenInput.value = otroInput.value;
                    this.appendChild(hiddenInput);

                    // Deshabilitar el select original
                    operadorSelect.disabled = true;
                }
            }
        });
    </script>
</body>
</html>