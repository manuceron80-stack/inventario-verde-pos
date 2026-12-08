<?php
require_once 'comun.php';
$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;
