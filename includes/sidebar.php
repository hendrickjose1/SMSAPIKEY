<nav class="sidebar">
    <div class="sidebar-header">
        <h3>
            <i class="fas fa-sim-card"></i>
            <span>M2M Center</span>
        </h3>
    </div>

    <ul class="sidebar-menu">
        <li>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="<?php echo ($pageTitle === 'Dashboard') ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/modules/chips/index.php" class="<?php echo ($pageTitle === 'Gestión de Chips') ? 'active' : ''; ?>">
                <i class="fas fa-sim-card"></i>
                <span>Chips</span>
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/modules/users/index.php" class="<?php echo ($pageTitle === 'Gestión de Usuarios') ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Usuarios</span>
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/modules/api/settings.php" class="<?php echo ($pageTitle === 'Conexión API') ? 'active' : ''; ?>">
                <i class="fas fa-plug"></i>
                <span>Conexión API</span>
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/modules/reports/index.php" class="<?php echo ($pageTitle === 'Reportes') ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Reportes</span>
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/modules/logs/index.php" class="<?php echo ($pageTitle === 'Logs del Sistema') ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-list"></i>
                <span>Logs del Sistema</span>
            </a>
        </li>
    </ul>
</nav>
