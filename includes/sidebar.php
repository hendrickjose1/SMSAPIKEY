<?php
// panel-m2m/includes/sidebar.php
?>
<!-- Sidebar -->
<nav class="sidebar">
    <div class="sidebar-header">
        <h3>
            <i class="fas fa-sim-card"></i>
            <span>M2M Center</span>
        </h3>
    </div>

    <ul class="sidebar-menu">
        <li>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/modules/chips/index.php" <?php echo strpos($_SERVER['PHP_SELF'], 'chips') !== false ? 'class="active"' : ''; ?>>
                <i class="fas fa-sim-card"></i>
                <span>Chips</span>
            </a>
        </li>
        <?php if (canPerformAction('view_users')): ?>
        <li>
            <a href="<?php echo BASE_URL; ?>/modules/users/index.php" <?php echo strpos($_SERVER['PHP_SELF'], 'users') !== false ? 'class="active"' : ''; ?>>
                <i class="fas fa-users"></i>
                <span>Usuarios</span>
            </a>
        </li>
        <?php endif; ?>
        <?php if (canPerformAction('manage_settings')): ?>
        <li>
            <a href="<?php echo BASE_URL; ?>/modules/api/settings.php" <?php echo strpos($_SERVER['PHP_SELF'], 'api') !== false ? 'class="active"' : ''; ?>>
                <i class="fas fa-plug"></i>
                <span>Conexión API</span>
            </a>
        </li>
        <?php endif; ?>
        <?php if (canPerformAction('view_reports')): ?>
        <li>
            <a href="<?php echo BASE_URL; ?>/modules/reports/index.php" <?php echo strpos($_SERVER['PHP_SELF'], 'reports') !== false ? 'class="active"' : ''; ?>>
                <i class="fas fa-chart-bar"></i>
                <span>Reportes</span>
            </a>
        </li>
        <?php endif; ?>
        <?php if (canPerformAction('view_logs')): ?>
        <li>
            <a href="<?php echo BASE_URL; ?>/modules/logs/index.php" <?php echo strpos($_SERVER['PHP_SELF'], 'logs') !== false ? 'class="active"' : ''; ?>>
                <i class="fas fa-clipboard-list"></i>
                <span>Logs del Sistema</span>
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar-small">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
            <div class="user-details">
                <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong><br>
                <small><?php echo $_SESSION['user_role']; ?></small>
            </div>
            <a href="<?php echo BASE_URL; ?>/logout.php" class="logout-btn" title="Salir">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</nav>

<style>
    .sidebar-footer {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 15px;
        background: rgba(0,0,0,0.1);
        border-top: 1px solid rgba(255,255,255,0.1);
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .user-avatar-small {
        width: 35px;
        height: 35px;
        background: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #667eea;
        font-weight: bold;
        font-size: 0.9rem;
    }

    .user-details {
        flex: 1;
        color: white;
    }

    .user-details strong {
        font-size: 0.9rem;
        display: block;
    }

    .user-details small {
        font-size: 0.8rem;
        opacity: 0.8;
    }

    .logout-btn {
        color: rgba(255,255,255,0.7);
        text-decoration: none;
        padding: 5px;
        transition: color 0.3s;
    }

    .logout-btn:hover {
        color: white;
    }
</style>