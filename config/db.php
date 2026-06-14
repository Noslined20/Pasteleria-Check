<?php
// config/db.php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/**
 * Devuelve una conexión mysqli lista para usar.
 * Recuerda cerrar $conn->close() cuando termines.
 */
function db(): mysqli {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    return $conn;
}

/**
 * Helper sencillo para traer una sola fila.
 * Uso:
 *   $row = db_fetch_one("SELECT * FROM tabla WHERE id=?", "i", [$id]);
 */
function db_fetch_one(string $sql, string $types = '', array $params = []): ?array {
    $conn = db();
    $stmt = $conn->prepare($sql);
    if ($types !== '' && $params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc() ?: null;
    $stmt->close();
    $conn->close();
    return $row;
}
