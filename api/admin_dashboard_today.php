<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_api.php';
session_start();
require_once __DIR__ . '/../config/db.php';

if (!($_SESSION['is_admin'] ?? false)) {
  http_response_code(401);
  echo json_encode(['success'=>false,'error'=>'No autorizado']);
  exit;
}

$hoy = date('Y-m-d');

function table_exists(mysqli $db, string $name): bool {
  $st = $db->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
  $st->bind_param('s',$name); $st->execute();
  $ok = (bool) $st->get_result()->fetch_row();
  $st->close(); return $ok;
}

try {
  $db = db();

  $hasHor = table_exists($db,'horarios');
  $hasPH  = table_exists($db,'persona_horario');
  $hasAs  = table_exists($db,'asistencias');
  $hasPer = table_exists($db,'personas');
  $hasDis = table_exists($db,'dispositivos');

  if (!$hasAs || !$hasPer) {
    echo json_encode([
      'success'=>true,
      'hoy'=>$hoy,
      'note'=>'Faltan tablas base (asistencias/personas).',
      'cards'=>['programadas'=>0,'presentes'=>0,'retardos'=>0,'faltas'=>0,'sin_salida'=>0,'lecturas'=>0],
      'top_dispositivos'=>[],
      'ultimos'=>[]
    ]);
    $db->close(); exit;
  }

  // Programadas (si no están horarios/persona_horario → 0)
  $programadas = 0;
  if ($hasHor && $hasPH) {
    $sqlProg = "SELECT COUNT(DISTINCT ph.persona_id) AS n
                FROM persona_horario ph
                WHERE ph.desde_fecha <= ? AND (ph.hasta_fecha IS NULL OR ph.hasta_fecha >= ?)";
    $st=$db->prepare($sqlProg); $st->bind_param('ss',$hoy,$hoy); $st->execute();
    $programadas = (int)($st->get_result()->fetch_assoc()['n'] ?? 0);
    $st->close();
  }

  // Presentes (al menos una ENTRADA hoy)
  $st=$db->prepare("SELECT COUNT(DISTINCT persona_id) n FROM asistencias WHERE DATE(ts)=? AND tipo='ENTRADA'");
  $st->bind_param('s',$hoy); $st->execute();
  $presentes = (int)($st->get_result()->fetch_assoc()['n'] ?? 0);
  $st->close();

  // Sin salida (entrada hoy pero no salida hoy)
  $sqlSinSalida = "
    SELECT COUNT(1) n FROM (
      SELECT persona_id
      FROM asistencias
      WHERE DATE(ts)=?
      GROUP BY persona_id
      HAVING SUM(tipo='ENTRADA')>0 AND SUM(tipo='SALIDA')=0
    ) x";
  $st=$db->prepare($sqlSinSalida); $st->bind_param('s',$hoy); $st->execute();
  $sin_salida = (int)($st->get_result()->fetch_assoc()['n'] ?? 0);
  $st->close();

  // Retardos (si hay horarios/persona_horario)
  $retardos = 0;
  if ($hasHor && $hasPH) {
    $sqlRet = "
      SELECT COUNT(1) n FROM (
        SELECT p.id,
               MIN(CASE WHEN a.tipo='ENTRADA' THEN a.ts END) he,
               CONCAT(?, ' ', h.entrada_hhmm, ':00') hora_esp,
               h.tolerancia_min tol
        FROM persona_horario ph
        JOIN personas p ON p.id=ph.persona_id
        JOIN horarios h  ON h.id=ph.horario_id
        LEFT JOIN asistencias a ON a.persona_id=p.id AND DATE(a.ts)=?
        WHERE ph.desde_fecha<=? AND (ph.hasta_fecha IS NULL OR ph.hasta_fecha>=?)
        GROUP BY p.id,h.entrada_hhmm,h.tolerancia_min
      ) t
      WHERE he IS NOT NULL AND TIMESTAMPDIFF(SECOND, hora_esp, he) > (tol*60)";
    $st=$db->prepare($sqlRet); $st->bind_param('ssss',$hoy,$hoy,$hoy,$hoy); $st->execute();
    $retardos = (int)($st->get_result()->fetch_assoc()['n'] ?? 0);
    $st->close();
  }

  // Faltas: programadas - presentes (si no hay horarios → 0)
  $faltas = ($hasHor && $hasPH) ? max(0, $programadas - $presentes) : 0;

  // Lecturas hoy
  $st=$db->prepare("SELECT COUNT(*) n FROM asistencias WHERE DATE(ts)=?");
  $st->bind_param('s',$hoy); $st->execute();
  $lecturas = (int)($st->get_result()->fetch_assoc()['n'] ?? 0);
  $st->close();

  // Top dispositivos
  $top = [];
  if ($hasDis) {
    $qTop="SELECT d.nombre, COUNT(*) c
           FROM asistencias a
           LEFT JOIN dispositivos d ON d.id=a.dispositivo_id
           WHERE DATE(a.ts)=?
           GROUP BY a.dispositivo_id
           ORDER BY c DESC LIMIT 5";
    $st=$db->prepare($qTop); $st->bind_param('s',$hoy); $st->execute();
    $rs=$st->get_result(); while($r=$rs->fetch_assoc()) $top[]=$r; $st->close();
  } else {
    // sin tabla dispositivos: cuenta “(sin nombre)”
    $st=$db->prepare("SELECT COUNT(*) c FROM asistencias WHERE DATE(ts)=?"); $st->bind_param('s',$hoy);
    $st->execute(); $c=(int)($st->get_result()->fetch_assoc()['c'] ?? 0); $st->close();
    if($c>0) $top=[['nombre'=>'—','c'=>$c]];
  }

  // Últimos 10
  $ult=[];
  $qUlt="SELECT a.ts, p.nombre, a.tipo, COALESCE(d.nombre,'—') dispositivo
        FROM asistencias a
        JOIN personas p ON p.id=a.persona_id
        LEFT JOIN dispositivos d ON d.id=a.dispositivo_id
        WHERE DATE(a.ts)=?
        ORDER BY a.ts DESC LIMIT 10";
  $st=$db->prepare($qUlt); $st->bind_param('s',$hoy); $st->execute();
  $rs=$st->get_result(); while($r=$rs->fetch_assoc()) $ult[]=$r; $st->close();

  $db->close();

  echo json_encode([
    'success'=>true,
    'hoy'=>$hoy,
    'cards'=>[
      'programadas'=>$programadas,
      'presentes'=>$presentes,
      'retardos'=>$retardos,
      'faltas'=>$faltas,
      'sin_salida'=>$sin_salida,
      'lecturas'=>$lecturas
    ],
    'top_dispositivos'=>$top,
    'ultimos'=>$ult
  ]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'error'=>'Error interno']);
}
