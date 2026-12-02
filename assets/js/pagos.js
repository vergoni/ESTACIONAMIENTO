
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    const $ = id => document.getElementById(id);

    // ==========================================
    // FORMATO DE MONEDA
    // ==========================================

    const moneda = new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    });

    function dinero(valor) {

        return moneda.format(Number(valor) || 0);

    }

    // ==========================================
    // NORMALIZAR TEXTO PARA BUSQUEDAS
    // ==========================================

    function normalizar(texto) {

        return String(texto || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase();

    }

    // ==========================================
    // BUSCADOR Y FILTROS DE PAGOS
    // ==========================================

    const buscar = $('buscarPago');
    const estado = $('filtroEstado');
    const concepto = $('filtroConcepto');
    const desde = $('fechaDesde');
    const hasta = $('fechaHasta');

    const filas = [
        ...$('listaPagos').querySelectorAll(
            'tr[data-estado]'
        )
    ];

    function filtrar() {

        const texto = normalizar(buscar.value.trim());

        const estadoSeleccionado = estado.value;
        const conceptoSeleccionado = concepto.value;

        const fechaInicial = desde.value;
        const fechaFinal = hasta.value;

        const rangoInvalido =
            fechaInicial &&
            fechaFinal &&
            fechaFinal < fechaInicial;

        hasta.setCustomValidity(
            rangoInvalido
                ? 'La fecha final no puede ser anterior a la inicial.'
                : ''
        );

        let visibles = 0;
        let pagados = 0;
        let cancelados = 0;

        let totalPagado = 0;
        let totalCancelado = 0;

        filas.forEach(fila => {

            const d = fila.dataset;

            const contenido = normalizar(
                d.busqueda + ' ' + fila.textContent
            );

            const visible =
                !rangoInvalido
                && contenido.includes(texto)
                && (!estadoSeleccionado
                    || d.estado === estadoSeleccionado)
                && (!conceptoSeleccionado
                    || d.concepto === conceptoSeleccionado)
                && (!fechaInicial
                    || d.fecha >= fechaInicial)
                && (!fechaFinal
                    || d.fecha <= fechaFinal);

            fila.hidden = !visible;

            fila.classList.toggle(
                'd-none',
                !visible
            );

            if (visible) {

                visibles++;

                const monto = Math.round(
                    Number(d.monto) * 100
                ) || 0;

                if (d.estado === 'Pagado') {

                    pagados++;
                    totalPagado += monto;

                } else if (d.estado === 'Cancelado') {

                    cancelados++;
                    totalCancelado += monto;

                }

            }

        });

        // MENSAJE SIN RESULTADOS

        const sinPagos = $('sinPagos');

        sinPagos.hidden = visibles !== 0;

        sinPagos.classList.toggle(
            'd-none',
            visibles !== 0
        );

        sinPagos.querySelector('td').textContent =
            rangoInvalido
                ? 'El rango de fechas no es válido.'
                : 'No se encontraron pagos.';

        // RESUMEN DE RESULTADOS FILTRADOS

        const resumen = $('resumenFiltro');

        resumen.replaceChildren();

        if (rangoInvalido) {

            const aviso = document.createElement('span');

            aviso.className = 'text-danger';

            aviso.textContent =
                'La fecha final debe ser igual o posterior a la inicial.';

            resumen.append(aviso);

            return;

        }

        const resultados = document.createElement('span');

        resultados.className = 'text-secondary';

        resultados.textContent =
            `${visibles} movimiento(s) | `;

        const ingresos = document.createElement('strong');

        ingresos.className = 'text-success';

        ingresos.textContent =
            `${pagados} pagado(s): ${dinero(totalPagado / 100)}`;

        const separador = document.createTextNode(' | ');

        const anulados = document.createElement('span');

        anulados.className = 'text-danger';

        anulados.textContent =
            `${cancelados} cancelado(s): ${dinero(totalCancelado / 100)}`;

        resumen.append(
            resultados,
            ingresos,
            separador,
            anulados
        );

    }

    buscar.addEventListener('input', filtrar);

    estado.addEventListener('change', filtrar);

    concepto.addEventListener('change', filtrar);

    desde.addEventListener('change', filtrar);

    hasta.addEventListener('change', filtrar);

    // ==========================================
    // DETALLES INDIVIDUALES DEL PAGO
    // ==========================================

    const modal = $('modalPago');

    const detalle = $('detallePago');

    function agregarDetalle(etiqueta, valor, color = '') {

        const dt = document.createElement('dt');

        const dd = document.createElement('dd');

        dt.className = 'col-6 text-secondary';

        dd.className = 'col-6 text-end text-break';

        if (color) {

            dd.classList.add(color);

        }

        dt.textContent = etiqueta;

        dd.textContent =
            valor === null ||
            valor === undefined ||
            valor === ''
                ? '—'
                : String(valor);

        detalle.append(dt, dd);

    }

    modal.addEventListener(
        'show.bs.modal', event => {

        detalle.replaceChildren();

        let pago;

        try {

            pago = JSON.parse(
                event.relatedTarget?.dataset.detalle || '{}'
            );

            if (!pago || !pago.id_pago) {

                throw new Error('Pago inválido');

            }

        } catch (error) {

            agregarDetalle(
                'Error',
                'No se pudo cargar el pago.',
                'text-danger'
            );

            return;

        }

        agregarDetalle(
            'ID del pago',
            '#' + pago.id_pago
        );

        agregarDetalle(
            'Folio',
            pago.folio,
            'text-info'
        );

        agregarDetalle(
            'Placa',
            pago.placa
        );

        agregarDetalle(
            'Cliente',
            pago.cliente || 'Anónimo'
        );

        agregarDetalle(
            'Tipo de cliente',
            pago.tipo_cliente === 'Anonimo'
                ? 'Anónimo'
                : pago.tipo_cliente
        );

        agregarDetalle(
            'RFC',
            pago.rfc
        );

        agregarDetalle(
            'Concepto',
            pago.concepto
        );

        agregarDetalle(
            'Fecha y hora',
            pago.fecha_pago
        );

        agregarDetalle(
            'Usuario que realizó el cobro',
            pago.cobrador
        );

        agregarDetalle(
            'Estado',
            pago.estado,
            pago.estado === 'Pagado'
                ? 'text-success'
                : 'text-danger'
        );

        const separador = document.createElement('hr');

        separador.className = 'col-12';

        detalle.append(separador);

        agregarDetalle(
            'Importe',
            dinero(pago.monto),
            pago.estado === 'Pagado'
                ? 'text-success'
                : 'text-danger'
        );

        const aviso = document.createElement('p');

        aviso.className =
            'col-12 small text-secondary mt-3';

        aviso.textContent =
            'Movimiento simulado de ONI ESTACIONAMIENTO. '
            + 'No representa una transacción bancaria real.';

        detalle.append(aviso);

    });

    modal.addEventListener(
        'hidden.bs.modal', () => {

        detalle.replaceChildren();

    });

    // ==========================================
    // INFORMACION DE LA GRAFICA
    // ==========================================

    document.querySelectorAll(
        '.grafica-pagos .barra-pago'
    ).forEach(barra => {

        const columna = barra.parentElement;

        const etiquetas = columna.querySelectorAll('small');

        if (etiquetas.length >= 2) {

            barra.title =
                etiquetas[1].textContent
                + ' | Ingresos: '
                + etiquetas[0].textContent;

        }

    });

    // ==========================================
    // INICIALIZAR MODULO
    // ==========================================

    filtrar();

});
