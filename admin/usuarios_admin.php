<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_headers.php';
require_once __DIR__ . '/_auth.php';
require_admin();
$PAGE_TITLE = 'Usuarios del sistema';
require_once __DIR__ . '/_layout_top.php';
?>

<style>
  /* --- Estilos Base --- */
  :root {
    --primary: #2563eb;
    --danger: #dc2626;
    --surface: #ffffff;
    --border: #e2e8f0;
    --text-main: #1e293b;
    --text-muted: #64748b;
  }

  /* Grid del Formulario */
  .grid-responsive {
    display: grid;
    gap: 1rem;
    grid-template-columns: 1fr; /* Móvil: 1 columna */
  }
  @media (min-width: 900px) {
    .grid-responsive { grid-template-columns: repeat(3, 1fr); /* PC: 3 columnas */ }
  }

  /* Inputs */
  .grid-responsive input {
    width: 100%;
    box-sizing: border-box;
    padding: 10px;
    border: 1px solid var(--border);
    border-radius: 8px;
  }

  /* Contenedor botón guardar */
  .flex-end {
    display: flex;
    align-items: flex-end;
    gap: 10px;
    flex-wrap: wrap;
  }

  /* --- Tabla Responsiva (Card View) --- */
  @media (max-width: 768px) {
    .table thead { display: none; }
    
    .table, .table tbody, .table tr, .table td {
      display: block;
      width: 100%;
      box-sizing: border-box;
    }

    .table tr {
      margin-bottom: 1.2rem;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
      overflow: hidden;
    }

    .table td {
      padding: 12px 20px;
      text-align: right;
      border-bottom: 1px solid #f1f5f9;
      position: relative;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .table td::before {
      content: attr(data-label);
      font-weight: 600;
      color: var(--text-muted);
      text-align: left;
    }

    /* Celda de Acciones en Móvil */
    .table td:last-child {
      display: block;
      background: #f8fafc;
      padding: 16px;
      border-bottom: none;
    }
    .table td:last-child::before { display: none; }

    /* Grid para los botones de acción en móvil */
    .acciones-grid {
      display: grid;
      gap: 8px;
      grid-template-columns: 1fr; /* Botones apilados para asegurar legibilidad */
    }
    .acciones-grid button {
      width: 100%;
      justify-content: center;
    }
  }

  /* En escritorio, los botones van en línea */
  @media (min-width: 769px) {
    .acciones-grid {
      display: flex;
      gap: 6px;
      flex-wrap: wrap;
    }
  }

  /* Botones con estilo */
  .btn-blue { background-color: var(--primary); color: white; border:none; }
  .btn-red { background-color: var(--danger); color: white; border:none; }
  .btn-outline { background-color: white; border: 1px solid var(--border); color: var(--text-main); }
</style>

<div class="card">
  <h2>Usuarios del sistema</h2>
  <p class="muted" style="margin-bottom: 1.5rem">Control de acceso al panel administrativo.</p>
  
  <div class="grid-responsive">
    <div>
      <label>Usuario</label>
      <input id="u_usuario" placeholder="ej. admin2">
    </div>
    <div>
      <label>Contraseña</label>
      <input id="u_pass" type="password" placeholder="Contraseña inicial">
    </div>
    <div class="flex-end">
      <button class="btn btn-blue" id="u_guardar" style="height: 42px;">Agregar usuario</button>
      <span id="u_msg" class="muted"></span>
    </div>
  </div>
</div>

<div class="card" style="margin-top: 1.5rem">
  <h2>Lista de usuarios</h2>
  <table class="table" id="tabla">
    <thead>
      <tr>
        <th>Usuario</th>
        <th>Estatus</th>
        <th>Creado</th>
        <th style="min-width:260px">Acciones</th>
      </tr>
    </thead>
    <tbody></tbody>
  </table>
</div>

<script>
const $ = q => document.querySelector(q);
const tbody = $('#tabla tbody');
const msg   = $('#u_msg');

function pill(on){
  return on 
    ? '<span class="pill" style="background:#dcfce7; color:#166534">Activo</span>' 
    : '<span class="pill" style="background:#f1f5f9; color:#64748b">Inactivo</span>';
}

async function loadUsuarios(){
  tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:20px">Cargando...</td></tr>';
  let data = null;
  try{
    const res = await fetch('/api/admin_usuarios.php',{cache:'no-store'});
    data = await res.json();
    if (!res.ok || !data || !data.success) {
      tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:red">Error cargando usuarios</td></tr>';
      return;
    }
  }catch(e){
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:red">Error de conexión</td></tr>';
    return;
  }

  const rows = data.rows || [];
  if(!rows.length){
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:20px">Sin usuarios registrados</td></tr>';
    return;
  }

  tbody.innerHTML = '';
  for(const r of rows){
    const tr = document.createElement('tr');
    
    // Inyectamos data-label y clases de botones
    tr.innerHTML = `
      <td data-label="Usuario"><strong>${r.usuario}</strong></td>
      <td data-label="Estatus">${pill(r.activo==1)}</td>
      <td data-label="Creado">${r.creado_ts}</td>
      <td data-label="Acciones">
        <div class="acciones-grid">
          <button class="btn btn-outline" data-reset="${r.id}">Cambiar contraseña</button>
          <button class="btn btn-outline" data-toggle="${r.id}">${r.activo==1?'Desactivar':'Activar'}</button>
          <button class="btn btn-red" data-del="${r.id}">Eliminar</button>
        </div>
      </td>`;
    tbody.appendChild(tr);
  }
  bindActions();
}

$('#u_guardar').onclick = async ()=>{
  const usuario = $('#u_usuario').value.trim();
  const pass    = $('#u_pass').value;
  if(!usuario || !pass){
    msg.textContent = 'Usuario y contraseña requeridos';
    msg.style.color = 'var(--danger)';
    return;
  }
  msg.textContent = 'Guardando...';
  msg.style.color = 'var(--text-muted)';
  
  try{
    const res = await fetch('/api/admin_usuarios.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({op:'create', usuario, pass})
    });
    const data = await res.json().catch(()=>null);
    if(!res.ok || !data || !data.success){
      msg.textContent = 'Error: '+(data?.error || res.statusText);
      msg.style.color = 'var(--danger)';
      return;
    }
    msg.textContent = '✔ Usuario creado';
    msg.style.color = 'green';
    $('#u_usuario').value = '';
    $('#u_pass').value = '';
    loadUsuarios();
  }catch(e){
    msg.textContent = 'Error: '+e.message;
  }
};

function bindActions(){
  // Cambiar contraseña
  tbody.querySelectorAll('button[data-reset]').forEach(btn=>{
    btn.onclick = async ()=>{
      const id = +btn.getAttribute('data-reset');
      const nueva = prompt('Nueva contraseña:');
      if(!nueva) return;
      
      try {
        const res = await fetch('/api/admin_usuarios.php',{
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({op:'reset_pass', id, pass:nueva})
        });
        const data = await res.json();
        if(data.success) alert('Contraseña actualizada'); 
        else alert('Error: '+(data.error||'Falló actualización'));
      } catch(e){ alert('Error de red'); }
    };
  });

  // Activar / desactivar
  tbody.querySelectorAll('button[data-toggle]').forEach(btn=>{
    btn.onclick = async ()=>{
      const id = +btn.getAttribute('data-toggle');
      // Deshabilitar para evitar doble click
      btn.disabled = true;
      try {
        const res = await fetch('/api/admin_usuarios.php',{
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({op:'toggle', id})
        });
        const data = await res.json();
        if(data.success) loadUsuarios(); else alert('Error: '+data.error);
      } catch(e){ alert('Error de red'); }
      btn.disabled = false;
    };
  });

  // Eliminar
  tbody.querySelectorAll('button[data-del]').forEach(btn=>{
    btn.onclick = async ()=>{
      const id = +btn.getAttribute('data-del');
      if(!confirm('¿Eliminar este usuario? Esta acción es irreversible.')) return;
      try {
        const res = await fetch('/api/admin_usuarios.php',{
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({op:'delete', id})
        });
        const data = await res.json();
        if(data.success) loadUsuarios(); else alert('Error: '+data.error);
      } catch(e){ alert('Error de red'); }
    };
  });
}

loadUsuarios();
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>