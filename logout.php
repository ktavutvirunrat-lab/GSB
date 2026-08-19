<?php
define('AUTH_SKIP', true);
require 'config.php';
session_destroy();
header('Location: login.php');
exit;
