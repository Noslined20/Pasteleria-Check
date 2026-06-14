<?php
// config/boot_headers.php
declare(strict_types=1);

// Fuerza HTTPS (si tu dominio tiene SSL) — hazlo SOLO en producción
if (
  (isset($_SERVER['HTTP_HOST']) && stripos($_SERVER['HTTP_HOST'], 'desarrollo.grupoac.mx') !== false) &&
  (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on')
) {
  $httpsUrl = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
  header('Location: ' . $httpsUrl, true, 301);
  exit;
}

// Cabeceras de seguridad básicas (equivalentes a las del .htaccess)
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// HSTS solo si ya estás en HTTPS
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
  header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Si más adelante auto-hospedamos librerías, podremos agregar CSP aquí.
