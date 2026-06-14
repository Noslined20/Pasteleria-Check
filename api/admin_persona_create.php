<?php
// api/admin_persona_create.php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_api.php';
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/config.php';



// seguridad mínima: solo si es admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
  http_response_code(401);
  echo json_encode(['success'=>false,'error'=>'No autorizado']);
  exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];

$nombre = trim((string)($data['nombre'] ?? ''));
$area   = trim((string)($data['area'] ?? ''));
$puesto = trim((string)($data['puesto'] ?? ''));

if ($nombre === '') {
  http_response_code(400);
  echo json_encode(['success'=>false,'error'=>'Nombre requerido']);
  exit;
}

function uuidv4(): string {
  $d = random_bytes(16);
  $d[6] = chr((ord($d[6]) & 0x0f) | 0x40); // version 4
  $d[8] = chr((ord($d[8]) & 0x3f) | 0x80); // variant
  return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
}

$uid = uuidv4();

try {
  $conn = db();
  $stmt = $conn->prepare("INSERT INTO personas(persona_uid, nombre, area, puesto, activo) VALUES(?,?,?,?,1)");
  $stmt->bind_param('ssss', $uid, $nombre, $area, $puesto);
  $stmt->execute();
  $stmt->close();

  echo json_encode(['success'=>true, 'uid'=>$uid]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'error'=>'Error al guardar']);
}
