<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_headers.php';
require_once __DIR__ . '/config/db.php';

try {
    $row = db_fetch_one('SELECT NOW() AS ahora');
    echo "<h3>Checador QR — Conexión OK</h3>";
    echo "<p>MySQL NOW(): <b>{$row['ahora']}</b></p>";
    echo "<p>Seguimos con las tablas...</p>";
} catch (Throwable $e) {
    http_response_code(500);
    echo "<h3>Error de conexión</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</pre>";
}
