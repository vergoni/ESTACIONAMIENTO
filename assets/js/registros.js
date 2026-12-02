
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
    // NUEVA ENTRADA VEHICULAR
    // ==========================================

    const modalEntrada = $('modalEntrada');
    const placa = $('placaEntrada');
    const horas = $('horasEntrada');

    const placasRegistradas = new Set(
        Array.from(
            $('placasRegistradas').options,
            opcion => opcion.value.toUpperCase()
        )
    );

    modalEntrada.addEventListener(
        'show.bs.modal', () => {

        modalEntrada.querySelector('form').reset();

        placa.value = '';
        horas.value = '1';

        placa.setCustomValidity('');
        horas.setCustomValidity('');

    });

    modalEntrada.addEventListener(
        'shown.bs.modal', () => {

        placa.focus();

    });

    function validarPlaca() {

        placa.value = placa.value
            .toUpperCase()
            .replace(/\s/g, '');

        if (!placa.value) {

            placa.setCustomValidity('');

        } else if (!placasRegistradas.has(placa.value)) {

            placa.setCustomValidity(
                'La placa no está registrada o el cliente está inactivo.'
            );

        } else {

            placa.setCustomValidity('');

        }

    }

    placa.addEventListener('input', validarPlaca);
    placa.addEventListener('change', validarPlaca);

    // ==========================================
    // VALIDAR HORAS CONTRATADAS
    // ==========================================

    function validarHoras() {

        const cantidad = Number(horas.value);

        horas.setCustomValidity(
            !Number.isInteger(cantidad)
            || cantidad < 1
            || cantidad > 8760
                ? 'Introduce una cantidad válida de horas.'
                : ''
        );

    }

    horas.addEventListener('input', validarHoras);

    // ==========================================
    // CONFIRMAR PAGOS, SALIDAS Y CANCELACIONES
    // ==========================================

    const operaciones = {

        pagar: {
            titulo: 'Realizar pago',
            boton: 'Realizar pago',
            color: 'btn-success',
            mensaje: folio =>
                `¿Deseas realizar el pago simulado del registro ${folio}?`
        },

        salida: {
            titulo: 'Registrar salida',
            boton: 'Confirmar salida',
            color: 'btn-primary',
            mensaje: folio =>
                `¿Deseas registrar la salida del vehículo con folio ${folio}? `
                + 'Se calcularán los excedentes, se liquidará el saldo '
                + 'pendiente y se liberará el espacio.'
        },

        cancelar: {
            titulo: 'Cancelar registro',
            boton: 'Cancelar registro',
            color: 'btn-danger',
            mensaje: folio =>
                `¿Deseas cancelar el registro ${folio}? `
                + 'El espacio volverá a estar disponible.'
        }

    };

    $('modalConfirmarRegistro').addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};

        const operacion = operaciones[d.accion];

        const boton = $('botonConfirmarRegistro');

        boton.disabled = true;

        $('accionConfirmarRegistro').value = '';
        $('idConfirmarRegistro').value = '';

        if (!operacion || !d.id) {

            $('tituloConfirmarRegistro').textContent =
                'Operación inválida';

            $('mensajeConfirmarRegistro').textContent =
                'No se pudo identificar el registro.';

            return;

        }

        $('accionConfirmarRegistro').value = d.accion;

        $('idConfirmarRegistro').value = d.id;

        $('tituloConfirmarRegistro').textContent =
            operacion.titulo;

        $('mensajeConfirmarRegistro').textContent =
            operacion.mensaje(d.folio || '');

        boton.textContent = operacion.boton;

        boton.classList.remove(
            'btn-primary',
            'btn-success',
            'btn-danger',
            'btn-warning'
        );

        boton.classList.add(operacion.color);

        boton.disabled = false;

    });

    // ==========================================
    // DETALLES DEL REGISTRO VEHICULAR
    // ==========================================

    const detalle = $('detalleRegistro');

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
            valor === null || valor === undefined || valor === ''
                ? '—'
                : String(valor);

        detalle.append(dt, dd);

    }

    $('modalDetalle').addEventListener(
        'show.bs.modal', event => {

        detalle.replaceChildren();

        let r;

        try {

            r = JSON.parse(
                event.relatedTarget?.dataset.detalle || '{}'
            );

            if (!r || !r.id_registro) {

                throw new Error('Registro inválido');

            }

        } catch (error) {

            agregarDetalle(
                'Error',
                'No se pudo cargar el registro.',
                'text-danger'
            );

            return;

        }

        agregarDetalle('Folio', r.folio, 'text-info');

        agregarDetalle(
            'Cliente',
            r.nombre || 'Anónimo'
        );

        agregarDetalle(
            'Tipo de cliente',
            r.tipo_cliente === 'Anonimo'
                ? 'Anónimo'
                : r.tipo_cliente
        );

        agregarDetalle('RFC', r.rfc);

        agregarDetalle('Placa', r.placa);

        agregarDetalle('Espacio', r.numero);

        agregarDetalle('Entrada', r.entrada);

        agregarDetalle(
            'Salida',
            r.salida || 'Dentro del estacionamiento'
        );

        agregarDetalle(
            'Horas contratadas',
            r.horas_contratadas + ' h'
        );

        agregarDetalle(
            'Horas cobradas',
            r.horas_cobradas + ' h'
        );

        agregarDetalle(
            'Horas mínimas',
            r.horas_minimas + ' h'
        );

        agregarDetalle(
            'Precio por hora',
            dinero(r.precio_hora)
        );

        agregarDetalle(
            'Subtotal',
            dinero(r.subtotal)
        );

        agregarDetalle(
            'Descuento aplicado',
            Number(r.porcentaje_descuento) + '%',
            'text-success'
        );

        agregarDetalle(
            'Importe del descuento',
            '-' + dinero(r.descuento),
            'text-success'
        );

        agregarDetalle(
            'Excedente registrado',
            dinero(r.excedente),
            Number(r.excedente) > 0
                ? 'text-warning'
                : ''
        );

        agregarDetalle(
            'Total registrado',
            dinero(r.total),
            'text-success'
        );

        agregarDetalle(
            'Estado del pago',
            r.estado_pago,
            r.estado_pago === 'Pagado'
                ? 'text-success'
                : r.estado_pago === 'Cancelado'
                    ? 'text-danger'
                    : 'text-warning'
        );

        agregarDetalle(
            'Estado del registro',
            r.estado_registro
        );

        // ESTIMACION PARA VEHICULOS ACTIVOS

        if (r.estado_registro === 'Activo') {

            const segundos = Math.max(
                0,
                Number(r.segundos) || 0
            );

            const h = Math.floor(segundos / 3600);

            const m = Math.floor(
                (segundos % 3600) / 60
            );

            const s = segundos % 60;

            const horasEstimadas = Math.max(
                Number(r.horas_contratadas),
                Math.ceil(segundos / 3600)
            );

            const horasExtra = Math.max(
                0,
                horasEstimadas
                - Number(r.horas_contratadas)
            );

            const excedenteEstimado =
                horasExtra * Number(r.precio_hora);

            const totalEstimado =
                Number(r.subtotal)
                - Number(r.descuento)
                + excedenteEstimado;

            agregarDetalle(
                'Tiempo transcurrido',
                `${h} h ${m} min ${s} s`,
                'text-info'
            );

            agregarDetalle(
                'Horas extra estimadas',
                horasExtra + ' h'
            );

            agregarDetalle(
                'Excedente estimado',
                dinero(excedenteEstimado),
                'text-warning'
            );

            agregarDetalle(
                'Total estimado',
                dinero(totalEstimado),
                'text-success'
            );

            const aviso = document.createElement('p');

            aviso.className =
                'col-12 small text-secondary mt-3';

            aviso.textContent =
                'Estimación al cargar la página. '
                + 'El importe definitivo se calculará '
                + 'en el servidor al registrar la salida.';

            detalle.append(aviso);

        }

    });

    // ==========================================
    // BUSCADOR Y FILTROS
    // ==========================================

    const filas = [
        ...$('listaRegistros').querySelectorAll(
            'tr[data-estado]'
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
            $('buscarRegistro').value.trim()
        );

        const estado = $('filtroRegistro').value;

        const pago = $('filtroPago').value;

        let visibles = 0;

        filas.forEach(fila => {

            const d = fila.dataset;

            const contenido = normalizar(
                d.busqueda + ' ' + fila.textContent
            );

            const visible =
                contenido.includes(texto)
                && (!estado || d.estado === estado)
                && (!pago || d.pago === pago);

            fila.hidden = !visible;

            fila.classList.toggle(
                'd-none',
                !visible
            );

            if (visible) visibles++;

        });

        $('sinRegistros').hidden =
            visibles !== 0;

        $('sinRegistros').classList.toggle(
            'd-none',
            visibles !== 0
        );

    }

    $('buscarRegistro').addEventListener(
        'input',
        filtrar
    );

    $('filtroRegistro').addEventListener(
        'change',
        filtrar
    );

    $('filtroPago').addEventListener(
        'change',
        filtrar
    );

    // ==========================================
    // EVITAR ENVIOS DUPLICADOS
    // ==========================================

    document.querySelectorAll(
        '#modalEntrada form, #modalConfirmarRegistro form'
    ).forEach(formulario => {

        formulario.addEventListener('submit', event => {

            if (formulario.dataset.enviando === '1') {

                event.preventDefault();

                return;

            }

            formulario.dataset.enviando = '1';

            const boton = formulario.querySelector(
                '.modal-footer button:not([data-bs-dismiss])'
            );

            if (boton) {

                boton.disabled = true;

                boton.replaceChildren();

                const spinner = document.createElement('span');

                spinner.className =
                    'spinner-border spinner-border-sm me-2';

                spinner.setAttribute('aria-hidden', 'true');

                boton.append(
                    spinner,
                    document.createTextNode('Procesando...')
                );

            }

        });

    });

    filtrar();

});
