<?php
require_once dirname(__DIR__) . '/config/app_config.php';
session_unset();
session_destroy();
header('Location: login.php');
exit();
