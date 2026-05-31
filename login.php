<?php
require_once 'includes/config.php';
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
header('Location: index.php');
exit();
