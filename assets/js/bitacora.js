
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    const $ = id => document.getElementById(id);

    const formulario = $('formBitacora');
    const desde = $('desde');
    const hasta = $('hasta');
    const buscar = $('buscar');
    const modal = $('modalBitacora');
    const detalle = $('detalleBitacora');

    // ==========================================
    // VALIDAR FILTROS DE FECHA
    // ==========================================

    function validarFechas() {

        if (!desde || !hasta) return true;

        const incorrectas =
            desde.value &&
            hasta.value &&
            desde.value > hasta.value;

        hasta.setCustomValidity(
            incorrectas
                ? 'La fecha final debe ser igual o posterior a la inicial.'
                : ''
        );

        return !incorrectas;

    }

    desde?.addEventListener('change', validarFechas);
    hasta?.addEventListener('change', validarFechas);

    formulario?.addEventListener('submit', evento => {

        if (buscar) {

            buscar.value = buscar.value.trim();

        }

        if (!validarFechas()) {

            evento.preventDefault();

            hasta.reportValidity();

        }

    });

    validarFechas();

    // ==========================================
    // COLORES SEGUN TIPO DE OPERACION
    // ==========================================

    function obtenerColor(accion) {

        const texto = String(accion || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');

        if (/cancel|elimin|baja|desactiv/.test(texto)) {

            return 'text-danger';

        }

        if (/edit|modific|actualiz/.test(texto)) {

            return 'text-warning';

        }

        if (/crea|alta|entrada|pago|registr/.test(texto)) {

            return 'text-success';

        }

        return 'text-info';

    }

    // ==========================================
    // CREAR CAMPOS DE DETALLE
    // ==========================================

    function agregarCampo(
        contenedor,
        etiqueta,
        valor,
        color = ''
    ) {

        const bloque = document.createElement('div');

        bloque.className = 'mb-3';

        const titulo = document.createElement('div');

        titulo.className =
            'small text-secondary mb-1';

        titulo.textContent = etiqueta;

        const contenido = document.createElement('div');

        contenido.className =
            'fw-medium text-break ' + color;

        contenido.textContent =
            valor === null ||
            valor === undefined ||
            valor === ''
                ? 'Sin información'
                : String(valor);

        bloque.append(titulo, contenido);

        contenedor.appendChild(bloque);

    }

    // ==========================================
    // MOSTRAR DETALLE DE LA OPERACION
    // ==========================================

    modal?.addEventListener('show.bs.modal', evento => {

        if (!detalle) return;

        detalle.replaceChildren();

        const boton = evento.relatedTarget;

        if (!boton) return;

        try {

            const datos = JSON.parse(
                boton.dataset.detalle || '{}'
            );

            const encabezado =
                document.createElement('div');

            encabezado.className =
                'border-bottom border-secondary pb-3 mb-3';

            const icono = document.createElement('i');

            icono.className =
                'bi bi-journal-check fs-2 me-2 ' +
                obtenerColor(datos.accion);

            const titulo = document.createElement('span');

            titulo.className =
                'fs-5 fw-semibold ' +
                obtenerColor(datos.accion);

            titulo.textContent =
                datos.accion || 'Operación';

            encabezado.append(icono, titulo);

            detalle.appendChild(encabezado);

            agregarCampo(
                detalle,
                'Identificador de operación',
                '#' + datos.id_bitacora
            );

            agregarCampo(
                detalle,
                'Usuario responsable',
                datos.usuario
            );

            agregarCampo(
                detalle,
                'Nombre',
                datos.nombre
            );

            agregarCampo(
                detalle,
                'Módulo',
                datos.modulo,
                'text-info'
            );

            agregarCampo(
                detalle,
                'Fecha y hora',
                datos.fecha
            );

            const separador =
                document.createElement('hr');

            separador.className = 'border-secondary';

            detalle.appendChild(separador);

            agregarCampo(
                detalle,
                'Descripción de la operación',
                datos.descripcion
            );

            // Indicador de solo lectura.

            const aviso = document.createElement('div');

            aviso.className =
                'alert alert-info mt-4 mb-0 small';

            const escudo = document.createElement('i');

            escudo.className =
                'bi bi-shield-check me-2';

            aviso.appendChild(escudo);

            aviso.append(
                'Este registro es de solo lectura.'
            );

            detalle.appendChild(aviso);

        } catch (error) {

            const aviso = document.createElement('div');

            aviso.className = 'alert alert-danger';

            aviso.textContent =
                'No se pudieron cargar los detalles de la operación.';

            detalle.appendChild(aviso);

        }

    });

    // ==========================================
    // LIMPIAR VENTANA AL CERRAR
    // ==========================================

    modal?.addEventListener('hidden.bs.modal', () => {

        detalle?.replaceChildren();

    });

});
