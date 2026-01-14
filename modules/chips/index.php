<?php
// modules/chips/index.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

protectPage();
if (!canPerformAction('view_chips')) {
    setFlash('danger', 'No tienes permisos para ver chips.');
    redirect(BASE_URL . '/dashboard.php');
}

$db = getDatabase();
$filters = [
    'estado' => $_GET['estado'] ?? '',
    'operador' => $_GET['operador'] ?? '',
    'search' => $_GET['search'] ?? ''
];
$chips = $db->getAllChips($filters);
$operadores = array_unique(array_column($chips, 'operador'));
$estados = ['activo', 'inactivo', 'suspendido', 'bloqueado'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['selected_chips'])) {
    if (!canPerformAction('edit_chips')) {
        setFlash('danger', 'No tienes permisos para esta acción.');
        redirect(BASE_URL . '/modules/chips/index.php');
    }
    // ... (lógica de acciones masivas)
}

$pageTitle = "Gestión de Chips";
$extraCss = '<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">';
require_once '../../includes/header.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1><i class="fas fa-sim-card"></i> Gestión de Chips</h1>
        <p>Administra y monitorea todos los chips del sistema.</p>
    </div>

    <!-- Resto del contenido de la página de chips aquí... -->

</div>

<?php
$extraJs = '
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $(\'#chipsTable\').DataTable({
                pageLength: 25,
                language: { url: "//cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json" }
            });
        });
        // ... (resto del JS)
    </script>
';
require_once '../../includes/footer.php';
?>
