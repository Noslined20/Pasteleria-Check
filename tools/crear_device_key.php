<?php
// tools/crear_device_key.php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$key = bin2hex(random_bytes(32)); // 64 hex
$nombre = 'Kiosko Principal';
$ubic  = 'Recepción';

$conn = db();
$stmt = $conn->prepare("INSERT INTO dispositivos(nombre, ubicacion, device_key, activo) VALUES(?,?,?,1)");
$stmt->bind_param('sss', $nombre, $ubic, $key);
$stmt->execute();
$stmt->close();

echo "<h3>Device creado</h3>";
echo "<p><b>device_key:</b> <code>{$key}</code></p>";
echo "<p>Abre el escáner con: <code>/scanner/index.php?device={$key}</code></p>";
echo "<p>Después <b>borra</b> este archivo (tools/crear_device_key.php).</p>";
