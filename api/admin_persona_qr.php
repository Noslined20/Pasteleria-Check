<?php
// api/admin_persona_qr.php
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

$uid = (string)($_GET['uid'] ?? '');
if ($uid === '') { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Falta uid']); exit; }

// Verifica que exista y esté activo
$conn = db();
$stmt = $conn->prepare("SELECT id, activo FROM personas WHERE persona_uid=? LIMIT 1");
$stmt->bind_param('s', $uid);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$p || (int)$p['activo'] !== 1) {
  http_response_code(404);
  echo json_encode(['success'=>false,'error'=>'Persona no encontrada/activa']);
  exit;
}

$firma = hash_hmac('sha256', $uid, QR_HMAC_SECRET);
$payload = "CHK1|{$uid}|{$firma}";
echo json_encode(['success'=>true, 'payload'=>$payload]);
