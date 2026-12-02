
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    const $ = id => document.getElementById(id);

    const modal = $('modalDescuento');
    const desde = $('desdeDescuento');
    const hasta = $('hastaDescuento');

    // VALIDAR RANGO DE HORAS

    function validarRango() {

        hasta.min = desde.value || '1';

        hasta.setCustomValidity(
            hasta.value && Number(hasta.value) < Number(desde.value)
                ? 'La hora final debe ser mayor o igual a la inicial.'
                : ''
        );

    }

    desde.addEventListener('input', validarRango);
    hasta.addEventListener('input', validarRango);

    // CREAR Y EDITAR DESCUENTOS

    modal.addEventListener('show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};
        const editar = d.accion === 'editar';

        modal.querySelector('form').reset();

        $('tituloDescuento').textContent =
            editar ? 'Editar descuento' : 'Nuevo descuento';

        $('accionDescuento').value =
            editar ? 'editar' : 'crear';

        $('idDescuento').value =
            editar ? d.id : '';

        $('nombreDescuento').value =
            editar ? d.nombre : '';

        $('tipoDescuento').value =
            editar ? d.tipo : 'Anonimo';

        desde.value =
            editar ? d.desde : '1';

        hasta.value =
            editar ? (d.hasta || '') : '';

        $('porcentajeDescuento').value =
            editar ? d.porcentaje : '';

        $('estadoDescuento').value =
            editar ? d.estado : 'Activo';

        validarRango();

    });

    // CONFIRMAR ELIMINACION Y CAMBIO DE ESTADO

    $('modalConfirmarDescuento').addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};

        const eliminar = d.accion === 'eliminar';
        const activar = d.estado !== 'Activo';

        const verbo = eliminar
            ? 'Eliminar'
            : activar
                ? 'Activar'
                : 'Desactivar';

        $('accionConfirmarDescuento').value =
            d.accion || '';

        $('idConfirmarDescuento').value =
            d.id || '';

        $('tituloConfirmarDescuento').textContent =
            verbo + ' descuento';

        $('mensajeConfirmarDescuento').textContent =
            `¿Deseas ${verbo.toLowerCase()} el descuento ${d.nombre || ''}?`
            + (eliminar ? ' Esta acción es permanente.' : '');

        const boton = $('botonConfirmarDescuento');

        boton.textContent = verbo;

        boton.classList.remove(
            'btn-danger',
            'btn-warning',
            'btn-success'
        );

        boton.classList.add(
            eliminar
                ? 'btn-danger'
                : activar
                    ? 'btn-success'
                    : 'btn-warning'
        );

        boton.disabled =
            !d.id ||
            !['estado', 'eliminar'].includes(d.accion);

    });

    // BUSCADOR Y FILTROS

    const filas = [
        ...$('listaDescuentos').querySelectorAll('tr[data-nombre]')
    ];

    const normalizar = s => s
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();

    function filtrar() {

        const texto = normalizar(
            $('buscarDescuento').value.trim()
        );

        const tipo = $('filtroTipo').value;
        const estado = $('filtroEstado').value;

        let visibles = 0;

        filas.forEach(fila => {

            const d = fila.dataset;

            const visible =
                normalizar(d.nombre + ' ' + d.tipo).includes(texto)
                && (!tipo || d.tipo === tipo)
                && (!estado || d.estado === estado);

            fila.hidden = !visible;

            fila.classList.toggle('d-none', !visible);

            if (visible) visibles++;

        });

        $('sinDescuentos').hidden = visibles !== 0;

        $('sinDescuentos').classList.toggle(
            'd-none',
            visibles !== 0
        );

    }

    $('buscarDescuento').addEventListener('input', filtrar);

    $('filtroTipo').addEventListener('change', filtrar);

    $('filtroEstado').addEventListener('change', filtrar);

    filtrar();

});
