<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) { echo json_encode(['success'=>false]); exit; }

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int)($data['id'] ?? 0);
    if($id <= 0) throw new Exception("ID inválido");

    $db = db();
    $db->query("DELETE FROM asignaciones_horarios WHERE id = $id");
    echo json_encode(['success' => true]);
} catch(Throwable $e) {
    http_response_code(200); echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}