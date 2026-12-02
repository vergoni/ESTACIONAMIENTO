
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    const $ = id => document.getElementById(id);

    const modalCliente = $('modalCliente');
    const tipoCliente = $('tipoCliente');
    const nombreCliente = $('nombreCliente');
    const rfcCliente = $('rfcCliente');
    const datosPensionado = $('datosPensionado');
    const vehiculoInicial = $('vehiculoInicial');

    // ==========================================
    // DATOS SEGUN EL TIPO DE CLIENTE
    // ==========================================

    function actualizarTipoCliente() {

        const pensionado =
            tipoCliente.value === 'Pensionado';

        datosPensionado.hidden = !pensionado;

        nombreCliente.required = pensionado;
        rfcCliente.required = pensionado;

        nombreCliente.disabled = !pensionado;
        rfcCliente.disabled = !pensionado;

        if (!pensionado) {

            nombreCliente.value = '';
            rfcCliente.value = '';

        }

    }

    tipoCliente.addEventListener(
        'change',
        actualizarTipoCliente
    );

    // ==========================================
    // CREAR Y EDITAR CLIENTES
    // ==========================================

    modalCliente.addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};
        const editar = Boolean(d.id);

        modalCliente.querySelector('form').reset();

        $('tituloCliente').textContent =
            editar ? 'Editar cliente' : 'Nuevo cliente';

        $('accionCliente').value =
            editar ? 'editar' : 'crear';

        $('idCliente').value =
            editar ? d.id : '';

        tipoCliente.value =
            editar ? d.tipo : 'Anonimo';

        nombreCliente.value =
            editar ? (d.nombre || '') : '';

        rfcCliente.value =
            editar ? (d.rfc || '') : '';

        vehiculoInicial.hidden = editar;
        vehiculoInicial.disabled = editar;

        actualizarTipoCliente();

    });

    // ==========================================
    // FORMATO DEL RFC
    // ==========================================

    rfcCliente.addEventListener('input', () => {

        rfcCliente.value = rfcCliente.value
            .toUpperCase()
            .replace(/\s/g, '');

    });

    // ==========================================
    // FORMATO DE LAS PLACAS
    // ==========================================

    document.querySelectorAll(
        'input[name="placa"]'
    ).forEach(input => {

        input.addEventListener('input', () => {

            input.value = input.value
                .toUpperCase()
                .replace(/\s/g, '');

        });

    });

    // ==========================================
    // AGREGAR VEHICULOS
    // ==========================================

    $('modalVehiculo').addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};

        $('modalVehiculo')
            .querySelector('form').reset();

        $('idVehiculoCliente').value =
            d.id || '';

    });

    // ==========================================
    // IDENTIFICADOR PERSONAL QR
    // ==========================================

    $('modalQR').addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};

        $('codigoCliente').value =
            d.codigo || '';

    });

    $('codigoCliente').addEventListener(
        'click', event => {

        event.target.select();

    });

    // ==========================================
    // ELIMINAR Y CAMBIAR ESTADO
    // ==========================================

    $('modalConfirmar').addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};

        const eliminar = d.accion === 'eliminar';
        const activar = d.estado !== 'Activo';

        const verbo = eliminar
            ? 'Eliminar'
            : activar
                ? 'Activar'
                : 'Desactivar';

        $('accionConfirmar').value =
            d.accion || '';

        $('idConfirmar').value =
            d.id || '';

        $('mensajeConfirmar').textContent =
            `¿Deseas ${verbo.toLowerCase()} al cliente #${d.id || ''}?`
            + (eliminar
                ? ' Esta accion es permanente.'
                : '');

        const boton = $('botonConfirmar');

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

    // ==========================================
    // BUSCADOR Y FILTROS
    // ==========================================

    const filas = [
        ...$('listaClientes').querySelectorAll(
            'tr[data-tipo]'
        )
    ];

    function normalizar(texto) {

        return String(texto || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase();

    }

    function filtrar() {

        const texto = normalizar(
            $('buscarCliente').value.trim()
        );

        const tipo = $('filtroTipo').value;
        const estado = $('filtroEstado').value;

        let visibles = 0;

        filas.forEach(fila => {

            const contenido =
                normalizar(fila.textContent);

            const visible =
                contenido.includes(texto)
                && (!tipo || fila.dataset.tipo === tipo)
                && (!estado || fila.dataset.estado === estado);

            fila.hidden = !visible;

            fila.classList.toggle(
                'd-none',
                !visible
            );

            if (visible) visibles++;

        });

        $('sinClientes').hidden = visibles !== 0;

        $('sinClientes').classList.toggle(
            'd-none',
            visibles !== 0
        );

    }

    $('buscarCliente').addEventListener(
        'input',
        filtrar
    );

    $('filtroTipo').addEventListener(
        'change',
        filtrar
    );

    $('filtroEstado').addEventListener(
        'change',
        filtrar
    );

    actualizarTipoCliente();
    filtrar();

});
