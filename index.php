<?php
require_once 'config/auth.php';

header('Location: ' . (is_logged_in() ? 'dashboard.php' : 'login.php'));
exit;
