<?php
// /api/admin_dispositivo_create.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';
session_start();

if (!($_SESSION['is_admin'] ?? false)) {
  echo json_encode(['success'=>false,'error'=>'No autorizado']); exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
  $input = json_decode(file_get_contents('php://input'), true);
  if (!$input || !isset($input['nombre'])) {
    throw new Exception('Datos inválidos');
  }

  $nombre = trim($input['nombre']);
  $ubicacion = trim($input['ubicacion'] ?? '');
  if ($nombre === '') throw new Exception('Nombre requerido');

  // Generar clave única (SHA256)
  $uid = bin2hex(random_bytes(16));
  $clave = hash('sha256', $uid . microtime(true));

  $db = db();
  $stmt = $db->prepare("INSERT INTO dispositivos (nombre, ubicacion, clave, activo) VALUES (?,?,?,1)");
  $stmt->bind_param('sss', $nombre, $ubicacion, $clave);
  $stmt->execute();
  $id = $stmt->insert_id;
  $stmt->close();
  $db->close();
// DESPUÉS (bien, apunta a /scanner/index.php y usa ?device=)
$base = 'https://desarrollo.grupoac.mx/scanner/index.php';
$url  = $base . '?device=' . urlencode($clave);


  echo json_encode([
    'success'=>true,
    'id'=>$id,
    'nombre'=>$nombre,
    'ubicacion'=>$ubicacion,
    'clave'=>$clave,
    'url'=>$url
  ]);

} catch (Throwable $e) {
  error_log('admin_dispositivo_create.php: '.$e->getMessage());
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
