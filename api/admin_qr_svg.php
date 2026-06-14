<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_debug.php';
require_once __DIR__ . '/../config/boot_headers.php';
require_once __DIR__ . '/_auth.php';
require_admin();
$PAGE_TITLE = 'Personas';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="card">
  <h2>Agregar persona</h2>
  <div class="grid-3">
    <div><label>Nombre</label><input id="p_nombre" placeholder="Nombre completo"></div>
    <div><label>Área</label><input id="p_area" placeholder="Área (opcional)"></div>
    <div><label>Puesto</label><input id="p_puesto" placeholder="Puesto (opcional)"></div>
  </div>
  <div class="flex mt-12">
    <button class="btn" id="btnCrear">Guardar</button>
    <span id="msg" class="muted"></span>
  </div>
</div>

<div class="card">
  <h2>Personas registradas</h2>
  <table class="table" id="tabla">
    <thead>
      <tr><th>Nombre</th><th>Área</th><th>Puesto</th><th>Estatus</th><th>Acciones</th></tr>
    </thead>
    <tbody></tbody>
  </table>
</div>

<!-- Modal QR -->
<div class="modal" id="modal">
  <div class="box">
    <h3 id="m_title">QR de persona</h3>

    <div id="qrwrap" class="mt-12" style="display:flex;justify-content:center">
      <div id="qrcode"></div>
    </div>

    <div class="mt-12">
      <div class="copy">Contenido (payload): <span id="m_payload" class="muted"></span></div>
    </div>

    <div class="footer" style="gap:8px">
      <button class="btn ghost" id="m_copy">Copiar</button>
      <!-- Ahora generamos descargas client-side -->
      <a class="btn" id="m_download_svg" href="#" download="qr_persona.svg">Descargar SVG</a>
      <a class="btn" id="m_download_png" href="#" download="qr_persona.png">Descargar PNG</a>
      <button class="btn" id="m_close">Cerrar</button>
    </div>
  </div>
</div>

<!-- Librería para generar QR en navegador -->
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>

<script>
const $ = q => document.querySelector(q);
const tbody = $('#tabla tbody');
const msg = $('#msg');

async function loadPersonas(){
  tbody.innerHTML = '<tr><td colspan="5">Cargando...</td></tr>';
  const res = await fetch('/api/admin_personas_list.php');
  const data = await res.json();
  if(!res.ok || !data.success){
    tbody.innerHTML = '<tr><td colspan="5">Error cargando</td></tr>'; return;
  }
  const rows = data.rows || [];
  if(!rows.length){ tbody.innerHTML = '<tr><td colspan="5">Sin registros</td></tr>'; return; }
  tbody.innerHTML = '';
  for (const r of rows){
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${r.nombre}</td>
      <td>${r.area ?? ''}</td>
      <td>${r.puesto ?? ''}</td>
      <td>${r.activo==1?'<span class="pill">Activo</span>':'Inactivo'}</td>
      <td class="flex">
        <button class="btn" data-qr="${r.persona_uid}" data-nom="${r.nombre}">Ver QR</button>
      </td>`;
    tbody.appendChild(tr);
  }
  tbody.querySelectorAll('button[data-qr]').forEach(btn=>{
    btn.onclick = ()=> openQR(btn.getAttribute('data-qr'), btn.getAttribute('data-nom'));
  });
}

$('#btnCrear').onclick = async ()=>{
  const nombre = $('#p_nombre').value.trim();
  const area   = $('#p_area').value.trim();
  const puesto = $('#p_puesto').value.trim();
  if(!nombre){ msg.textContent='Nombre requerido'; return; }
  msg.textContent='Guardando...';
  const res = await fetch('/api/admin_persona_create.php', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({nombre, area, puesto})
  });
  const data = await res.json();
  msg.textContent = (!res.ok || !data.success) ? ('Error: '+(data?.error||res.statusText)) : '✔ Guardado';
  if (data.success){ $('#p_nombre').value=''; $('#p_area').value=''; $('#p_puesto').value=''; loadPersonas(); }
};

/* ========================= QR MODAL ========================= */
const modal   = $('#modal'),
      mTitle  = $('#m_title'),
      mPayload = $('#m_payload'),
      qrcodeEl  = $('#qrcode'),
      mClose  = $('#m_close'),
      mCopy   = $('#m_copy'),
      dlSVG   = $('#m_download_svg'),
      dlPNG   = $('#m_download_png');

let lastQRInstance = null;

async function openQR(uid, nombre){
  // Pedimos payload al backend
  const res = await fetch('/api/admin_persona_qr.php?uid='+encodeURIComponent(uid));
  const data = await res.json();
  if(!res.ok || !data.success){ alert('Error: '+(data?.error||res.statusText)); return; }

  const payload = data.payload;
  mPayload.textContent = payload;
  mTitle.textContent = 'QR de ' + nombre;

  // Generar QR en canvas (qrcodejs renderiza canvas por defecto)
  qrcodeEl.innerHTML = ""; // limpiar
  lastQRInstance = new QRCode(qrcodeEl, {
    text: payload,
    width: 240,
    height: 240,
    correctLevel: QRCode.CorrectLevel.M
  });

  // Preparar descargas (SVG y PNG) client-side
  prepareDownloads(payload);

  modal.style.display = 'flex';
}

// Construye un SVG a partir de la matriz del QR de qrcodejs (sin servidor)
function buildSVGFromQRCode(qrInstance, size=240, margin=0){
  // qrcodejs expone la matriz en _oQRCode
  const o = qrInstance._oQRCode;
  if(!o || typeof o.getModuleCount !== 'function') return null;

  const count = o.getModuleCount();
  const scale = Math.floor((size - margin*2) / count) || 1;
  const dim   = count * scale + margin*2;

  let rects = '';
  for(let r=0; r<count; r++){
    for(let c=0; c<count; c++){
      if(o.isDark(r,c)){
        const x = margin + c*scale;
        const y = margin + r*scale;
        rects += `<rect x="${x}" y="${y}" width="${scale}" height="${scale}" fill="#000"/>`;
      }
    }
  }
  const svg = `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="${dim}" height="${dim}" viewBox="0 0 ${dim} ${dim}">
  <rect width="100%" height="100%" fill="#fff"/>
  ${rects}
</svg>`;
  return svg;
}

function prepareDownloads(payload){
  // PNG desde canvas:
  const canvas = qrcodeEl.querySelector('canvas');
  if(canvas){
    const url = canvas.toDataURL('image/png');
    dlPNG.href = url;
    dlPNG.download = 'qr_persona.png';
  }else{
    dlPNG.removeAttribute('href');
  }

  // SVG desde la matriz del QR (sin servidor)
  const svg = buildSVGFromQRCode(lastQRInstance, 240, 0);
  if(svg){
    const blob = new Blob([svg], {type:'image/svg+xml'});
    const url  = URL.createObjectURL(blob);
    dlSVG.href = url;
    dlSVG.download = 'qr_persona.svg';
  }else{
    dlSVG.removeAttribute('href');
  }
}

mClose.onclick = ()=> modal.style.display='none';
mCopy.onclick  = async ()=> {
  try { await navigator.clipboard.writeText(mPayload.textContent); mCopy.textContent='Copiado'; setTimeout(()=>mCopy.textContent='Copiar',1200); }
  catch { alert('No se pudo copiar'); }
};

loadPersonas();
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>

