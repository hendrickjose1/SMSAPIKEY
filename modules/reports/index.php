<?php
// modules/reports/index.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

protectPage();
if (!canPerformAction('view_reports')) {
    setFlash('danger', 'No tienes permisos para ver reportes.');
    redirect(BASE_URL . '/dashboard.php');
}

// ... (toda la lógica de PHP para la página de reportes)

$pageTitle = "Reportes";
require_once '../../includes/header.php';
?>

<div class="main-content">
    <div class="reports-container">
        <div class="reports-header">
            <h2><i class="fas fa-chart-bar"></i> Reportes del Sistema</h2>
            <p>Estadísticas y análisis del sistema M2M.</p>
        </div>

        <!-- Resto del contenido de la página de reportes aquí... -->

    </div>
</div>

<?php
$extraJs = '
    <script>
        // ... (todo el JS para la página de reportes)
    </script>
';
require_once '../../includes/footer.php';
?>
