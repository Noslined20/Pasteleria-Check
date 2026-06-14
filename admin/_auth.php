<?php
// admin/_auth.php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config/config.php';

function require_admin(): void {
  if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: /admin/login.php');
    exit;
  }
}
