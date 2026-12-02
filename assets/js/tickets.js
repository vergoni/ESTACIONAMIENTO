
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
    // NORMALIZAR TEXTO
    // ==========================================

    function normalizar(texto) {

        return String(texto || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase();

    }

    // ==========================================
    // BUSCADOR Y FILTROS
    // ==========================================

    const buscar = $('buscarTicket');
    const filtro = $('filtroTicket');

    const filas = [
        ...$('listaTickets').querySelectorAll(
            'tr[data-estado]'
        )
    ];

    function filtrar() {

        const texto = normalizar(buscar.value.trim());

        const estado = filtro.value;

        let visibles = 0;

        filas.forEach(fila => {

            const contenido = normalizar(
                fila.dataset.busqueda
            );

            const visible =
                contenido.includes(texto)
                && (!estado
                    || fila.dataset.estado === estado);

            fila.hidden = !visible;

            fila.classList.toggle(
                'd-none',
                !visible
            );

            if (visible) visibles++;

        });

        const sinTickets = $('sinTickets');

        sinTickets.hidden = visibles !== 0;

        sinTickets.classList.toggle(
            'd-none',
            visibles !== 0
        );

        sinTickets.querySelector('td').textContent =
            'No se encontraron comprobantes.';

    }

    buscar.addEventListener('input', filtrar);

    filtro.addEventListener('change', filtrar);

    // ==========================================
    // ELEMENTOS DEL TICKET DIGITAL
    // ==========================================

    const modal = $('modalTicket');
    const detalle = $('detalleTicket');
    const imagenQr = $('imagenQrTicket');
    const avisoQr = $('avisoQrTicket');
    const imprimir = $('imprimirTicket');

    let ticketActual = null;

    function agregarDetalle(etiqueta, valor, clase = '') {

        const dt = document.createElement('dt');
        const dd = document.createElement('dd');

        dt.className = 'col-6';

        dd.className = 'col-6 text-end text-break';

        if (clase) {

            dd.classList.add(clase);

        }

        dt.textContent = etiqueta;

        dd.textContent =
            valor === null ||
            valor === undefined ||
            valor === ''
                ? '—'
                : String(valor);

        if (etiqueta === 'Fecha de generación') {
            dt.classList.add('ticket-print-extra');
            dd.classList.add('ticket-print-extra');
        }
        detalle.append(dt, dd);

    }

    function mostrarElemento(elemento, mostrar) {

        elemento.hidden = !mostrar;

        elemento.classList.toggle(
            'd-none',
            !mostrar
        );

    }

    // ==========================================
    // CARGAR CODIGO QR
    // ==========================================

    let solicitudQr = 0;

    function cargarQr(codigo) {

        const solicitud = ++solicitudQr;

        mostrarElemento(imagenQr, false);

        mostrarElemento(avisoQr, true);

        avisoQr.textContent =
            'Generando código QR...';

        imprimir.disabled = true;

        const url = new URL(window.location.href);

        url.search = '';

        url.searchParams.set('archivo', 'qr');

        url.searchParams.set('codigo', codigo);

        const imagen = new Image();

        imagen.onload = () => {

            if (solicitud !== solicitudQr) return;

            imagenQr.src = imagen.src;

            mostrarElemento(imagenQr, true);

            mostrarElemento(avisoQr, false);

            imprimir.disabled = false;

        };

        imagen.onerror = () => {

            if (solicitud !== solicitudQr) return;

            imagenQr.removeAttribute('src');

            mostrarElemento(imagenQr, false);

            mostrarElemento(avisoQr, true);

            avisoQr.textContent =
                'QR no disponible. Verifica la biblioteca local.';

            imprimir.disabled = false;

        };

        imagen.src = url.toString();

    }

    // ==========================================
    // ABRIR TICKET DIGITAL
    // ==========================================

    modal.addEventListener(
        'show.bs.modal', event => {

        detalle.replaceChildren();

        ticketActual = null;

        solicitudQr++;

        imagenQr.removeAttribute('src');

        mostrarElemento(imagenQr, false);

        mostrarElemento(avisoQr, false);

        imprimir.disabled = true;

        let ticket;

        try {

            ticket = JSON.parse(
                event.relatedTarget?.dataset.ticket || '{}'
            );

            if (
                !ticket ||
                !ticket.id_ticket ||
                !ticket.codigo_validacion
            ) {

                throw new Error('Ticket inválido');

            }

        } catch (error) {

            agregarDetalle(
                'Error',
                'No se pudo cargar el comprobante.',
                'text-danger'
            );

            return;

        }

        ticketActual = ticket;

        // DATOS GENERALES

        agregarDetalle(
            'Folio',
            ticket.folio
        );

        agregarDetalle(
            'Placa',
            ticket.placa
        );

        agregarDetalle(
            'Cliente',
            ticket.tipo_cliente === 'Anonimo'
                ? 'Anónimo'
                : ticket.tipo_cliente
        );

        agregarDetalle(
            'Espacio',
            ticket.numero
        );

        agregarDetalle(
            'Entrada',
            ticket.entrada
        );

        agregarDetalle(
            'Salida',
            ticket.salida || 'Vehículo dentro'
        );

        agregarDetalle(
            'Fecha de generación',
            ticket.fecha_generacion
        );

        // SEPARADOR

        const separador = document.createElement('hr');

        separador.className = 'col-12';

        detalle.append(separador);

        // IMPORTE Y ESTADOS

        agregarDetalle(
            'TOTAL',
            dinero(ticket.total),
            'fw-bold'
        );

        agregarDetalle(
            'Estado del pago',
            ticket.estado_pago,
            'fw-bold'
        );

        agregarDetalle(
            'Estado del ticket',
            ticket.estado_ticket === 'Valido'
                ? 'Válido'
                : ticket.estado_ticket,
            'fw-bold'
        );

        // GENERAR QR

        cargarQr(ticket.codigo_validacion);

    });

    // ==========================================
    // LIMPIAR VENTANA AL CERRAR
    // ==========================================

    modal.addEventListener(
        'hidden.bs.modal', () => {

        solicitudQr++;

        ticketActual = null;

        detalle.replaceChildren();

        imagenQr.removeAttribute('src');

        mostrarElemento(imagenQr, false);

        mostrarElemento(avisoQr, false);

        imprimir.disabled = true;

    });

    // ==========================================
    // IMPRIMIR COMPROBANTE
    // ==========================================

    imprimir.addEventListener('click', () => {

        if (!ticketActual) return;

        const source = document.getElementById('ticketImprimible');
        const frame = document.createElement('iframe');
        frame.style.cssText = 'position:fixed;width:0;height:0;border:0;right:0;bottom:0';
        document.body.appendChild(frame);
        const doc = frame.contentDocument;
        doc.open();
        doc.write(`<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Ticket</title><style>
        @page{margin:3mm} *{box-sizing:border-box} html,body{margin:0;padding:0;background:white;color:black;font:8pt/1.15 Arial,sans-serif}
        article{width:100%;max-width:52mm;margin:0 auto;padding:1mm;text-align:center;break-inside:avoid}
        h2{font-size:10pt;margin:0 0 1mm} p{font-size:7pt;margin:0 0 1mm}
        dl{display:grid;grid-template-columns:34% 66%;margin:1mm 0;padding:1mm 0;border-block:1px dashed #777;text-align:left}
        dt,dd{margin:0;padding:.55mm 0;overflow-wrap:anywhere} dd{text-align:right} hr{grid-column:1/-1;width:100%;border:0;border-top:1px dashed #aaa;margin:1mm 0}
        img{display:block;width:30mm;height:30mm;margin:1mm auto} [hidden],.d-none,.ticket-print-extra{display:none!important}
        </style></head><body></body></html>`);
        doc.close();
        const copy = doc.importNode(source,true);
        doc.body.appendChild(copy);
        const qr = copy.querySelector('img');
        const print = () => {
            frame.contentWindow.addEventListener('afterprint', () => frame.remove(), {once:true});
            frame.contentWindow.focus();
            frame.contentWindow.print();
        };
        if(qr && !qr.hidden && !qr.complete){qr.addEventListener('load',print,{once:true});qr.addEventListener('error',()=>{qr.hidden=true;print();},{once:true});} else {print();}

    });

    // ==========================================
    // EVITAR GENERACIONES DUPLICADAS
    // ==========================================

    document.querySelectorAll(
        '#listaTickets form'
    ).forEach(formulario => {

        formulario.addEventListener(
            'submit', event => {

            if (formulario.dataset.enviando === '1') {

                event.preventDefault();

                return;

            }

            formulario.dataset.enviando = '1';

            const boton = formulario.querySelector(
                'button'
            );

            if (boton) {

                boton.disabled = true;

                boton.replaceChildren();

                const spinner =
                    document.createElement('span');

                spinner.className =
                    'spinner-border spinner-border-sm me-2';

                spinner.setAttribute(
                    'aria-hidden',
                    'true'
                );

                boton.append(
                    spinner,
                    document.createTextNode('Procesando...')
                );

            }

        });

    });

    // ==========================================
    // INICIALIZAR MODULO
    // ==========================================

    filtrar();

});
