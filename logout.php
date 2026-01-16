<?php
// panel-m2m/logout.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

destroyUserSession();
setFlash('info', 'Has cerrado sesión correctamente');
redirect('login.php');
?>