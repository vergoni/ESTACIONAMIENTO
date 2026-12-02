
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    const $ = id => document.getElementById(id);

    // CREAR Y EDITAR TARIFAS

    const modal = $('modalTarifa');

    modal.addEventListener('show.bs.modal', event => {

        const data = event.relatedTarget?.dataset || {};
        const editar = data.accion === 'editar';

        modal.querySelector('form').reset();

        $('tituloTarifa').textContent =
            editar ? 'Editar tarifa' : 'Nueva tarifa';

        $('accionTarifa').value = editar ? 'editar' : 'crear';
        $('idTarifa').value = editar ? data.id : '';
        $('espacioTarifa').value = editar ? data.espacio : '';
        $('horasTarifa').value = editar ? data.horas : '1';
        $('precioTarifa').value = editar ? data.precio : '';
        $('estadoTarifa').value = editar ? data.estado : 'Activa';

    });

    // CONFIRMAR ELIMINACION Y CAMBIO DE ESTADO

    $('modalConfirmarTarifa').addEventListener('show.bs.modal', event => {

        const data = event.relatedTarget?.dataset || {};

        const eliminar = data.accion === 'eliminar';
        const activar = data.estado !== 'Activa';

        const verbo = eliminar
            ? 'Eliminar'
            : activar
                ? 'Activar'
                : 'Desactivar';

        $('accionConfirmarTarifa').value = data.accion || '';
        $('idConfirmarTarifa').value = data.id || '';

        $('tituloConfirmarTarifa').textContent =
            verbo + ' tarifa';

        $('mensajeConfirmarTarifa').textContent =
            `¿Deseas ${verbo.toLowerCase()} la tarifa del espacio ${data.numero || ''}?`
            + (eliminar ? ' Esta acción es permanente.' : '');

        const boton = $('botonConfirmarTarifa');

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
            !data.id ||
            !['estado', 'eliminar'].includes(data.accion);

    });

    // BUSCADOR Y FILTROS

    const filas = [
        ...$('listaTarifas').querySelectorAll('tr[data-numero]')
    ];

    function filtrar() {

        const texto = $('buscarTarifa')
            .value.trim().toLowerCase();

        const estado = $('filtroTarifa').value;

        let visibles = 0;

        filas.forEach(fila => {

            const visible =
                fila.dataset.numero.toLowerCase().includes(texto)
                && (!estado || fila.dataset.estado === estado);

            fila.hidden = !visible;

            fila.classList.toggle('d-none', !visible);

            if (visible) visibles++;

        });

        $('sinTarifas').hidden = visibles !== 0;

    }

    $('buscarTarifa').addEventListener('input', filtrar);

    $('filtroTarifa').addEventListener('change', filtrar);

    filtrar();

});
