<?php
// config/boot_debug.php
declare(strict_types=1);

// Mostrar errores en pantalla (temporal)
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Log a archivo (útil si el servidor oculta los errores)
$logDir = __DIR__ . '/../storage/logs';
if (!is_dir($logDir)) { @mkdir($logDir, 0775, true); }
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/php_error.log');

// Captura fatales y muestra mensaje claro
set_exception_handler(function(Throwable $e){
  http_response_code(500);
  echo "<pre style='white-space:pre-wrap'>";
  echo "ERROR: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "\n";
  echo htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8') . ':' . $e->getLine() . "\n\n";
  echo htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8');
  echo "</pre>";
});
register_shutdown_function(function(){
  $e = error_get_last();
  if ($e && in_array($e['type'], [E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR], true)) {
    http_response_code(500);
    echo "<pre style='white-space:pre-wrap'>";
    echo "FATAL: {$e['message']} \n{$e['file']}:{$e['line']}";
    echo "</pre>";
  }
});
