<?php
// modules/api/settings.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

protectPage();
if (!canPerformAction('manage_settings')) {
    setFlash('danger', 'No tienes permisos para acceder a esta sección.');
    redirect(BASE_URL . '/dashboard.php');
}

// ... (toda la lógica de PHP para la página de configuración)

$pageTitle = "Conexión API";
require_once '../../includes/header.php';
?>

<div class="main-content">
    <div class="settings-container">
        <div class="settings-header">
            <h2><i class="fas fa-plug"></i> Configuración de Conexión API</h2>
            <p>Configura la conexión con M2M Center API.</p>
        </div>

        <!-- Resto del contenido de la página de configuración aquí... -->

    </div>
</div>

<?php
$extraJs = '
    <script>
        // ... (todo el JS para la página de configuración)
    </script>
';
require_once '../../includes/footer.php';
?>
