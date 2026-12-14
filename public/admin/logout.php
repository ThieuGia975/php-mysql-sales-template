<?php

require_once '/var/www/src/config/app.php';

unset(
    $_SESSION['staff_id'],
    $_SESSION['admin_id'],
    $_SESSION['admin_name'],
    $_SESSION['admin_redirect']
);

session_regenerate_id(true);

redirect('/admin/login.php');
