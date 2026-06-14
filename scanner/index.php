<?php
// scanner/index.php
declare(strict_types=1);
// Intentamos cargar los headers de seguridad si existen
if(file_exists(__DIR__ . '/../config/boot_headers.php')){
    require_once __DIR__ . '/../config/boot_headers.php';
}

$deviceKey = isset($_GET['device']) ? preg_replace('/[^a-f0-9]/i','', (string)$_GET['device']) : '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Kiosko · Escáner de Asistencia</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no"/>
  <style>
    :root{ --ok:#22c55e; --err:#ef4444; --bg:#0f172a; --text:#f8fafc; --muted:#94a3b8; --card:#1e293b; --primary:#2563eb; }
    body{ background:var(--bg); color:var(--text); margin:0; font-family: system-ui, sans-serif; height: 100vh; display: flex; flex-direction: column; }
    * { box-sizing: border-box; }
    .view-section { flex: 1; display: none; place-content: center; text-align: center; padding: 20px; }
    .view-section.active { display: grid; } 
    .logo-area { width: 120px; height: 120px; background: var(--card); border-radius: 30px; margin: 0 auto 2rem; display: flex; align-items: center; justify-content: center; font-size: 3rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3); }
    .btn-big { background: var(--primary); color: white; border: none; padding: 1.2rem 3rem; font-size: 1.2rem; border-radius: 16px; cursor: pointer; font-weight: 700; transition: transform 0.2s; }
    .btn-big:active { transform: scale(0.95); }
    .cam-wrapper { position: relative; width: 100%; max-width: 400px; aspect-ratio: 1/1; border-radius: 24px; overflow: hidden; border: 4px solid var(--card); background: #000; margin: 0 auto; }
    video { width: 100%; height: 100%; object-fit: cover; }
    .scan-region { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 70%; height: 70%; border: 2px solid rgba(255, 255, 255, 0.3); border-radius: 12px; box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.5); }
    .scan-line { width: 100%; height: 2px; background: var(--primary); position: absolute; top: 0; animation: scanning 2s infinite; box-shadow: 0 0 8px var(--primary); }
    @keyframes scanning { 0%, 100% {top: 0;} 50% {top: 100%;} }
    .result-box { margin-top: 1.5rem; padding: 1rem; border-radius: 16px; background: var(--card); min-height: 80px; display: flex; flex-direction: column; justify-content: center; }
    .res-val { font-size: 1.2rem; font-weight: 700; }
    .ok { background: #064e3b; color: #6ee7b7; border: 1px solid #059669; }
    .err { background: #7f1d1d; color: #fca5a5; border: 1px solid #dc2626; }
    .blocked-overlay { position: absolute; top:0; left:0; width:100%; height:100%; background: rgba(15, 23, 42, 0.95); z-index: 10; display: none; flex-direction: column; align-items: center; justify-content: center; color: var(--err); font-weight: bold; }
  </style>
</head>
<body>

<section id="view-welcome" class="view-section active">
  <div class="logo-area">🕒</div>
  <h1 style="font-size: 2.5rem; margin-bottom: 0.5rem;">Kiosko</h1>
  <p style="color:var(--muted); margin-bottom: 3rem;">Inicia el escáner para registrar asistencia</p>
  <button class="btn-big" onclick="goToScanner()">INGRESAR</button>
</section>

<section id="view-app" class="view-section" style="place-content: start; padding-top: 2rem;">
  <div class="cam-wrapper">
    <video id="video" playsinline muted></video>
    <div class="scan-region"><div class="scan-line"></div></div>
    <div id="remoteBlock" class="blocked-overlay">
        <div style="font-size:3rem; margin-bottom:1rem;">🚫</div>
        <div>ACCESO BLOQUEADO</div>
        <div style="font-size:0.8rem; color:var(--muted); margin-top:10px;">Consulte al administrador</div>
    </div>
  </div>
  
  <div class="result-box" id="resultBox">
    <div id="resText">Esperando código QR...</div>
  </div>

  <div style="margin-top: 2rem; display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; width: 100%; max-width: 400px; margin-left: auto; margin-right: auto;">
      <button class="btn-big" id="btnToggle" style="background:var(--card); font-size:1rem; padding:1rem;">Pausar</button>
      <button class="btn-big" onclick="location.reload()" style="background:#334155; font-size:1rem; padding:1rem;">Salir</button>
  </div>
</section>

<script src="https://unpkg.com/jsqr@1.4.0/dist/jsQR.js"></script>
<script>
  const video = document.getElementById('video');
  const resultBox = document.getElementById('resultBox');
  const resText = document.getElementById('resText');
  const remoteBlock = document.getElementById('remoteBlock');
  
  let isScanning = false;
  let isProcessing = false;
  let deviceActive = true;
  let stream = null;
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d', { willReadFrequently: true });

  function getDeviceKey() { return localStorage.getItem('device_key') || "<?= $deviceKey ?>"; }

  function goToScanner(){
     const key = getDeviceKey();
     if(!key) { alert("Error: No hay clave de dispositivo configurada."); return; }
     localStorage.setItem('device_key', key);
     document.getElementById('view-welcome').classList.remove('active');
     document.getElementById('view-app').classList.add('active');
     startCamera();
     startHeartbeat();
  }

  function startHeartbeat(){
      checkRemoteStatus();
      setInterval(checkRemoteStatus, 15000); // Revisar cada 15 segundos
  }

  async function checkRemoteStatus(){
      const key = getDeviceKey();
      try {
          // --- CORRECCIÓN DE RUTA: de /api/ a ../api/ ---
          const res = await fetch('../api/api_device_status.php?device_key=' + key);
          const data = await res.json();
          
          if(data.active === false){
              deviceActive = false;
              remoteBlock.style.display = 'flex';
              stopCamera();
          } else {
              if(!deviceActive) {
                  deviceActive = true;
                  remoteBlock.style.display = 'none';
                  startCamera();
              }
          }
      } catch(e) { console.error("Heartbeat error", e); }
  }

  async function startCamera() {
      if(isScanning || !deviceActive) return;
      try {
          stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } });
          video.srcObject = stream;
          await video.play();
          isScanning = true;
          requestAnimationFrame(tick);
      } catch (err) { resText.textContent = "Error: Sin acceso a cámara"; }
  }

  function stopCamera() {
      isScanning = false;
      if(stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
  }

  function tick() {
      if(!isScanning) return;
      if (video.readyState === video.HAVE_ENOUGH_DATA) {
          canvas.height = video.videoHeight;
          canvas.width = video.videoWidth;
          ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
          if(!isProcessing && deviceActive) {
              const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
              const code = jsQR(imageData.data, imageData.width, imageData.height);
              if (code) handleScan(code.data);
          }
      }
      requestAnimationFrame(tick);
  }

  async function handleScan(payload) {
      isProcessing = true;
      resText.textContent = "Validando...";
      resultBox.className = "result-box";

      try {
          // --- CORRECCIÓN DE RUTA: de /api/ a ../api/ ---
          const res = await fetch('../api/api_scan_register.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ payload, device_key: getDeviceKey() })
          });
          const data = await res.json();

          if(data.success) {
              resultBox.className = "result-box ok";
              resText.innerHTML = `✅ ${data.tipo}<br><small>${data.persona}</small>`;
          } else {
              resultBox.className = "result-box err";
              resText.textContent = data.error || "Código no válido";
          }
      } catch (e) { resText.textContent = "Error de conexión"; }

      setTimeout(() => {
          isProcessing = false;
          resultBox.className = "result-box";
          resText.textContent = "Esperando código QR...";
      }, 4000);
  }
</script>
</body>
</html>