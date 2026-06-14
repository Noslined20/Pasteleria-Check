// scanner/scanner.js

// Reloj
const clockEl = document.getElementById('clock');
setInterval(() => {
  const d = new Date();
  const pad = n => String(n).padStart(2,'0');
  clockEl.textContent = `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}, 500);

// Device key
const deviceInput = document.getElementById('deviceKey');
const saveBtn = document.getElementById('saveDevice');
const params = new URLSearchParams(location.search);
const deviceFromUrl = params.get('device');
if (deviceFromUrl) {
  localStorage.setItem('device_key', deviceFromUrl);
  deviceInput.value = deviceFromUrl;
} else {
  deviceInput.value = localStorage.getItem('device_key') || '';
}
saveBtn.onclick = () => {
  const v = deviceInput.value.trim();
  if (!v) { alert('Pega tu device_key'); return; }
  localStorage.setItem('device_key', v);
  alert('Clave guardada');
};

let html5QrCode = null;
const readerEl = document.getElementById('reader');
const startBtn = document.getElementById('startScan');
const stopBtn  = document.getElementById('stopScan');
const resultEl = document.getElementById('result');

function setStatus(ok, msg) {
  resultEl.className = 'result ' + (ok ? 'ok' : 'err');
  resultEl.innerHTML = msg;
}

async function sendScan(payload) {
  const device_key = localStorage.getItem('device_key') || '';
  if (!device_key) { setStatus(false, 'Falta device_key'); return; }

  try {
    const res = await fetch('../api/api_scan_register.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ device_key, payload })
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      setStatus(false, `Error: ${data?.error || res.statusText}`);
      return;
    }
    setStatus(true, `✅ ${data.persona} — ${data.tipo} — ${data.hora}`);
  } catch {
    setStatus(false, 'Error de red o servidor');
  }
}

function onScanSuccess(decodedText) {
  // Esperamos: CHK1|<uid>|<firma>
  if (!decodedText || decodedText.indexOf('|') === -1) {
    setStatus(false, 'QR no válido');
    return;
  }
  stopScan();                  // 1 lectura por botón
  sendScan(decodedText);
}

async function startScan() {
  try {
    if (!window.Html5Qrcode) {
      alert('No se cargó la librería de cámara');
      return;
    }
    html5QrCode = new Html5Qrcode("reader");
    startBtn.disabled = true;
    stopBtn.disabled = false;
    await html5QrCode.start(
      { facingMode: "environment" },
      { fps: 10, qrbox: 280 },
      onScanSuccess
    );
  } catch {
    startBtn.disabled = false;
    stopBtn.disabled = true;
    setStatus(false, 'No se pudo iniciar la cámara. Concede permisos.');
  }
}
async function stopScan() {
  try {
    if (html5QrCode) {
      await html5QrCode.stop();
      await html5QrCode.clear();
      html5QrCode = null;
    }
  } finally {
    startBtn.disabled = false;
    stopBtn.disabled = true;
  }
}

startBtn.onclick = startScan;
stopBtn.onclick = stopScan;
