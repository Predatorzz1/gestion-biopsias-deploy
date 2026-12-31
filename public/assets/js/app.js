/**
 * Lógica de interfaz y modales del Sistema de Biopsias (XSS-safe).
 */

function escapeHtml(value) {
    if (value === null || value === undefined) {
        return '';
    }
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function editarBiopsia(data = null) {
    if (data) {
        $('#id_biopsia_edit').val(data.id_biopsia || '');
        $('#id_paciente').val(data.id_paciente || '');
        $('#organo').val(data.organo || '');
        $('#fecha_ingreso').val(data.fecha_ingreso || '');
        $('#observaciones').val(data.observaciones || '');
        $('#estado').val(data.estado || 'Pendiente');
    } else {
        $('#id_biopsia_edit').val('');
        $('#fecha_ingreso').val(window.APP_TODAY || new Date().toISOString().slice(0, 10));
        $('#observaciones').val('');
        $('#estado').val('Pendiente');
    }
    $('#modal-biopsia').modal('show');
}

function editarUsuario(data = null) {
    if (data) {
        $('#id_usuario_edit').val(data.id_usuario || '');
        $('#username_new').val(data.username || '');
        $('#password_new').val('').prop('required', false);
        $('#password_help').removeClass('d-none');
        $('#rol_new').val(data.rol || 'TEC');
    } else {
        $('#id_usuario_edit').val('');
        $('#username_new').val('');
        $('#password_new').val('').prop('required', true);
        $('#password_help').addClass('d-none');
        $('#rol_new').val('TEC');
    }
    $('#modal-usuario').modal('show');
}

function editarPaciente(data = null) {
    if (data) {
        $('#id_paciente_edit').val(data.id_paciente || '');
        $('#rut_paciente').val(data.rut || '').prop('readonly', true);
        $('#nombre_paciente').val(data.nombre || '');
        $('#apellido_paciente').val(data.apellido || '');
        $('#fecha_nacimiento').val(data.fecha_nacimiento || '');
        $('#prevision').val(data.prevision || 'FONASA');
        $('#telefono_paciente').val(data.telefono || '');
        $('#correo_paciente').val(data.correo || '');
        $('#direccion_paciente').val(data.direccion || '');

        $('#btn_save_paciente')
            .text('Actualizar Ficha')
            .removeClass('btn-primary')
            .addClass('btn-success');
    } else {
        $('#id_paciente_edit').val('');
        $('#rut_paciente').val('').prop('readonly', false);
        $('#nombre_paciente').val('');
        $('#apellido_paciente').val('');
        $('#fecha_nacimiento').val('');
        $('#prevision').val('FONASA');
        $('#telefono_paciente').val('');
        $('#correo_paciente').val('');
        $('#direccion_paciente').val('');

        $('#btn_save_paciente')
            .text('Guardar Paciente')
            .removeClass('btn-success')
            .addClass('btn-primary');
    }
    $('#modal-paciente').modal('show');
}

function verModalAuditoria(btn) {
    let antes = {};
    let despues = {};

    try {
        antes = JSON.parse(btn.getAttribute('data-antes') || '{}') || {};
    } catch (_) {
        antes = {};
    }

    try {
        despues = JSON.parse(btn.getAttribute('data-despues') || '{}') || {};
    } catch (_) {
        despues = {};
    }

    const renderizarDatos = (obj) => {
        const keys = Object.keys(obj);
        if (keys.length === 0) {
            return '<i>(Vacío / No aplica)</i>';
        }

        let html = '<ul class="list-unstyled mb-0">';
        for (const key of keys) {
            const safeKey = escapeHtml(key.toUpperCase());
            const rawVal = obj[key];
            const safeVal = rawVal === null || rawVal === '' ? '<i>null</i>' : escapeHtml(rawVal);

            if (key === 'observaciones') {
                html += `<li class="mt-2 text-primary"><b>${safeKey}:</b><br><span class="text-dark">${safeVal}</span></li>`;
            } else {
                html += `<li><b>${safeKey}:</b> ${safeVal}</li>`;
            }
        }
        return html + '</ul>';
    };

    $('#audit-antes').html(renderizarDatos(antes));
    $('#audit-despues').html(renderizarDatos(despues));
    $('#modal-auditoria-detalle').modal('show');
}
