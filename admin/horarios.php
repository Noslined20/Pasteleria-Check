<?php
// admin/horarios.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: login.php');
    exit;
}

$PAGE_TITLE = 'Horarios y Turnos';
require_once __DIR__ . '/_layout_top.php';
?>

<style>
    .schedule-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
    @media (max-width: 1100px) { .schedule-grid { grid-template-columns: 1fr; } }
    .time-badge { background: var(--primary-light); color: var(--primary); padding: 4px 10px; border-radius: 6px; font-weight: 700; font-family: 'Courier New', monospace; }
    .input-group { margin-bottom: 1rem; }
    .input-group label { display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.4rem; color: var(--text-main); }
    .input-group input, .input-group select { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; font-family: inherit; }
    .btn-save { background: var(--primary); color: white; border: none; padding: 12px 20px; border-radius: 10px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 8px; width: 100%; justify-content: center; transition: all 0.2s; }
    .btn-save:hover { filter: brightness(0.9); transform: translateY(-2px); }
</style>

<div class="schedule-grid">
    <section>
        <div class="card">
            <h3 style="font-weight:700; margin-bottom:1.5rem;">Definir Turnos</h3>
            <form id="formHorario">
                <div class="input-group"><label>Nombre del Turno</label><input type="text" id="h_nombre" required></div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                    <div class="input-group"><label>Hora Entrada</label><input type="time" id="h_entrada" required></div>
                    <div class="input-group"><label>Hora Salida</label><input type="time" id="h_salida" required></div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                    <div class="input-group"><label>Tolerancia (Min)</label><input type="number" id="h_tolerancia" value="15" required></div>
                    <div class="input-group"><label>Descanso (Min)</label><input type="number" id="h_descanso" value="60" required></div>
                </div>
                <button type="submit" class="btn-save" style="margin-top:1rem;"><i data-lucide="plus-circle"></i> Crear Turno</button>
            </form>
        </div>
        <div class="card" style="margin-top:1.5rem;">
            <h4 style="margin-bottom:1rem; font-size:0.9rem; color:var(--text-muted);">Turnos Registrados</h4>
            <div id="listaTurnos" style="display:grid; gap:10px;">Cargando turnos...</div>
        </div>
    </section>

    <section>
        <div class="card">
            <h3 style="font-weight:700; margin-bottom:1.5rem;">Asignar a Empleado</h3>
            <form id="formAsignacion">
                <div class="input-group">
                    <label>Seleccionar Empleado</label>
                    <select id="a_persona" required><option value="">Buscando empleados...</option></select>
                </div>
                <div class="input-group">
                    <label>Seleccionar Turno</label>
                    <select id="a_horario" required><option value="">Buscando turnos...</option></select>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                    <div class="input-group"><label>Desde Fecha</label><input type="date" id="a_desde" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="input-group"><label>Hasta (Opcional)</label><input type="date" id="a_hasta"></div>
                </div>
                <button type="submit" class="btn-save" style="background:#10b981; margin-top:1rem;"><i data-lucide="check-circle"></i> Confirmar Asignación</button>
            </form>
        </div>
        <div class="card" style="margin-top:1.5rem;">
            <h4 style="margin-bottom:1rem; font-size:0.9rem; color:var(--text-muted);">Asignaciones Vigentes</h4>
            <div id="listaAsignaciones" style="display:grid; gap:10px;">Cargando asignaciones...</div>
        </div>
    </section>
</div>

<script>
// VARIABLES GLOBALES
let turnosDisponibles = [];

// ==========================================
// 1. ESCUCHADORES DE EVENTOS (LA SOLUCIÓN AL ERROR)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    // Escuchar el formulario de crear turno
    document.getElementById('formHorario').addEventListener('submit', function(e) {
        e.preventDefault(); // Evita que la página recargue
        guardarTurno();
    });

    // Escuchar el formulario de asignar turno
    document.getElementById('formAsignacion').addEventListener('submit', function(e) {
        e.preventDefault(); // Evita que la página recargue
        guardarAsignacion();
    });
    
    // Cargar datos iniciales
    loadTurnos();
    loadAsignaciones();
});

// ==========================================
// 2. CARGAR TURNOS (READ)
// ==========================================
async function loadTurnos() {
    try {
        const res = await fetch('../api/admin_horarios_list.php');
        const data = await res.json();
        const contenedor = document.getElementById('listaTurnos');
        const selectHorario = document.getElementById('a_horario');
        
        if (!data.success || !data.rows || data.rows.length === 0) {
            contenedor.innerHTML = '<p style="text-align:center; color:var(--text-muted);">No hay turnos creados.</p>';
            selectHorario.innerHTML = '<option value="">Crea un turno primero...</option>';
            return;
        }

        let html = '';
        let opciones = '<option value="">Seleccionar turno...</option>';
        turnosDisponibles = data.rows; 
        
        turnosDisponibles.forEach(t => {
            const entrada = t.entrada_hhmm.substring(0, 5);
            const salida = t.salida_hhmm.substring(0, 5);
            html += `
                <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; border:1px solid var(--border); border-radius:12px; background:white;">
                    <div><div style="font-weight:700;">${t.nombre}</div><div style="font-size:0.75rem; color:var(--text-muted);">Tol: ${t.tolerancia_min}m | Desc: ${t.descanso_min}m</div></div>
                    <div style="display:flex; gap:8px;">
                        <span class="time-badge">${entrada}</span>
                        <span class="time-badge">${salida}</span>
                        <button type="button" onclick="borrarTurno(${t.id})" style="border:none; background:#fee2e2; color:#991b1b; border-radius:6px; cursor:pointer; padding:6px;"><i data-lucide="trash-2" size="16"></i></button>
                    </div>
                </div>`;
            opciones += `<option value="${t.id}">${t.nombre} (${entrada} - ${salida})</option>`;
        });
        
        contenedor.innerHTML = html;
        selectHorario.innerHTML = opciones;
        lucide.createIcons();
    } catch (e) { console.error("Error Carga Turnos:", e); }
}

// ==========================================
// 3. CARGAR ASIGNACIONES (READ)
// ==========================================
async function loadAsignaciones() {
    try {
        const res = await fetch('../api/admin_asignaciones_list.php');
        const data = await res.json();
        
        const selectPersona = document.getElementById('a_persona');
        if(data.personas && data.personas.length > 0) {
            selectPersona.innerHTML = '<option value="">Seleccionar empleado...</option>' + data.personas.map(p => `<option value="${p.id}">${p.nombre}</option>`).join('');
        } else { selectPersona.innerHTML = '<option value="">No hay empleados registrados</option>'; }

        const contenedor = document.getElementById('listaAsignaciones');
        if (!data.vigentes || data.vigentes.length === 0) {
            contenedor.innerHTML = '<p style="text-align:center; color:var(--text-muted);">Nadie tiene turno asignado.</p>';
            return;
        }

        let html = '';
        data.vigentes.forEach(a => {
            html += `
                <div style="padding:12px; border:1px solid var(--border); border-radius:12px; background:white;">
                    <div style="display:flex; justify-content:space-between;"><div style="font-weight:700;">${a.nombre}</div><button type="button" onclick="borrarAsignacion(${a.id})" style="border:none; background:none; color:#991b1b; cursor:pointer;"><i data-lucide="x-circle" size="18"></i></button></div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:4px;"><span style="font-size:0.8rem; color:var(--primary); font-weight:600;">${a.horario}</span><span style="font-size:0.75rem; color:var(--text-muted);">Desde: ${a.desde_fecha}</span></div>
                </div>`;
        });
        contenedor.innerHTML = html;
        lucide.createIcons();
    } catch (e) { console.error("Error Carga Asig:", e); }
}

// ==========================================
// 4. FUNCIONES DE GUARDAR Y BORRAR (CREATE/DELETE)
// ==========================================
async function guardarTurno() {
    const payload = {
        nombre: document.getElementById('h_nombre').value,
        entrada: document.getElementById('h_entrada').value,
        salida: document.getElementById('h_salida').value,
        tolerancia: document.getElementById('h_tolerancia').value,
        descanso: document.getElementById('h_descanso').value
    };
    try {
        const res = await fetch('../api/admin_horario_create.php', { 
            method: 'POST', 
            headers: { 'Content-Type': 'application/json' }, // <-- RESTAURADO
            body: JSON.stringify(payload) 
        });
        const data = await res.json();
        
        if(data.success) { 
            document.getElementById('formHorario').reset(); 
            loadTurnos(); 
        } else {
            alert("Error: " + data.error);
        }
    } catch(e) { 
        console.error(e);
        alert("Error de red al guardar el turno. Revisa la consola."); 
    }
}

async function borrarTurno(id) {
    if(!confirm("¿Borrar este turno?")) return;
    try {
        const res = await fetch('../api/admin_horario_delete.php', { 
            method:'POST', 
            headers: { 'Content-Type': 'application/json' },
            body:JSON.stringify({id}) 
        });
        const data = await res.json();
        if(data.success) { 
            loadTurnos(); 
            loadAsignaciones(); 
        } else alert("Error: " + data.error);
    } catch(e){}
}

async function guardarAsignacion() {
    const payload = {
        persona_id: document.getElementById('a_persona').value,
        horario_id: document.getElementById('a_horario').value,
        desde: document.getElementById('a_desde').value,
        hasta: document.getElementById('a_hasta').value
    };
    try {
        const res = await fetch('../api/admin_asignacion_create.php', { 
            method: 'POST', 
            headers: { 'Content-Type': 'application/json' }, // <-- RESTAURADO
            body: JSON.stringify(payload) 
        });
        const data = await res.json();
        if(data.success) { 
            document.getElementById('formAsignacion').reset(); 
            loadAsignaciones(); 
        } else alert("Error: " + data.error);
    } catch(e) { 
        console.error(e);
        alert("Error de red al asignar el turno."); 
    }
}

async function borrarAsignacion(id) {
    if(!confirm("¿Quitar esta asignación?")) return;
    try {
        const res = await fetch('../api/admin_asignacion_delete.php', { 
            method:'POST', 
            headers: { 'Content-Type': 'application/json' },
            body:JSON.stringify({id}) 
        });
        const data = await res.json();
        if(data.success) loadAsignaciones();
    } catch(e){}
}
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>