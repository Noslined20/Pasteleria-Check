<?php
// api/admin_personas_list.php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_api.php';
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
  http_response_code(401);
  echo json_encode(['success'=>false,'error'=>'No autorizado']);
  exit;
}

try {
  $conn = db();
  $res = $conn->query("SELECT id, persona_uid, nombre, area, puesto, activo FROM personas ORDER BY id DESC");
  $rows = $res->fetch_all(MYSQLI_ASSOC);
  $res->close();
  $conn->close();

  echo json_encode(['success'=>true, 'rows'=>$rows]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'error'=>'Error al listar']);
}
