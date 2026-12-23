<?php
require_once __DIR__ . "/../sesion.php";

function admin_logged_in(): bool {
  return isset($_SESSION["admin_id"]);
}

function require_admin(): void {
  if (!admin_logged_in()) {
    header("Location: admin-login");
    exit;
  }
}