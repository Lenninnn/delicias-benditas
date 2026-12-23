<?php
require_once __DIR__ . "/../sesion.php";

$_SESSION = [];

session_destroy();

header("Location: admin-login");
exit;