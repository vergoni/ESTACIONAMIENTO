
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    const $ = id => document.getElementById(id);

    // ==========================================
    // CREAR Y EDITAR OPERADORES
    // ==========================================

    const modalOperador = $('modalOperador');

    modalOperador.addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};
        const editar = Boolean(d.id);

        modalOperador.querySelector('form').reset();

        $('tituloOperador').textContent =
            editar ? 'Editar operador' : 'Nuevo operador';

        $('accionOperador').value =
            editar ? 'editar' : 'crear';

        $('idOperador').value = d.id || '';

        $('op_nombre').value = d.nombre || '';
        $('op_usuario').value = d.usuario || '';

        $('op_numero_empleado').value =
            d.numeroEmpleado || '';

        $('op_telefono').value = d.telefono || '';
        $('op_correo').value = d.correo || '';

        $('op_fecha_contratacion').value =
            d.fechaContratacion || fechaActual();

        const contrasena = $('op_contrasena');

        contrasena.value = '';
        contrasena.required = !editar;

        contrasena.placeholder = editar
            ? 'Dejar vacía para conservar contraseña'
            : 'Mínimo 8 caracteres';

    });

    // ==========================================
    // FECHA LOCAL
    // ==========================================

    function fechaActual() {

        const fecha = new Date();

        const anio = fecha.getFullYear();

        const mes = String(
            fecha.getMonth() + 1
        ).padStart(2, '0');

        const dia = String(
            fecha.getDate()
        ).padStart(2, '0');

        return `${anio}-${mes}-${dia}`;

    }

    // ==========================================
    // FORMATO DEL NUMERO DE EMPLEADO
    // ==========================================

    $('op_numero_empleado').addEventListener(
        'input', event => {

        event.target.value = event.target.value
            .toUpperCase()
            .replace(/\s/g, '');

    });

    // ==========================================
    // VALIDAR NOMBRE DE USUARIO
    // ==========================================

    const usuario = $('op_usuario');

    usuario.pattern = '[A-Za-z0-9_.\\-]{3,50}';

    usuario.addEventListener('input', () => {

        usuario.setCustomValidity(
            usuario.value &&
            !/^[A-Za-z0-9_.-]{3,50}$/.test(usuario.value)
                ? 'Usa entre 3 y 50 caracteres válidos.'
                : ''
        );

    });

    modalOperador.addEventListener(
        'show.bs.modal', () => {

        usuario.setCustomValidity('');

    });

    // ==========================================
    // VALIDAR CONTRASENA
    // ==========================================

    const contrasena = $('op_contrasena');

    function validarContrasena() {

        const longitud = new TextEncoder()
            .encode(contrasena.value).length;

        contrasena.setCustomValidity(
            longitud > 72
                ? 'La contraseña supera los 72 bytes.'
                : ''
        );

    }

    contrasena.addEventListener(
        'input',
        validarContrasena
    );

    modalOperador.addEventListener(
        'show.bs.modal', () => {

        contrasena.setCustomValidity('');

    });

    // ==========================================
    // ASIGNACION DE TURNOS
    // ==========================================

    const modalAsignar = $('modalAsignar');
    const inicio = $('inicioAsignar');
    const fin = $('finAsignar');

    function validarFechas() {

        fin.min = inicio.value || '';

        fin.setCustomValidity(
            fin.value &&
            inicio.value &&
            fin.value < inicio.value
                ? 'La fecha final no puede ser anterior al inicio.'
                : ''
        );

    }

    modalAsignar.addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};

        modalAsignar.querySelector('form').reset();

        $('idAsignar').value = d.id || '';

        inicio.value = fechaActual();
        fin.value = '';

        validarFechas();

    });

    inicio.addEventListener('input', validarFechas);
    fin.addEventListener('input', validarFechas);

    // ==========================================
    // FINALIZAR ASIGNACIONES
    // ==========================================

    document.querySelectorAll(
        '#listaOperadores form'
    ).forEach(formulario => {

        const accion = formulario.querySelector(
            'input[name="accion"]'
        );

        if (accion?.value !== 'finalizar') return;

        formulario.addEventListener('submit', event => {

            const confirmar = window.confirm(
                '¿Deseas finalizar esta asignación de turno?'
            );

            if (!confirmar) {

                event.preventDefault();

            }

        });

    });

    // ==========================================
    // IDENTIFICADOR DE CREDENCIAL QR
    // ==========================================

    $('modalQR').addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};

        $('codigoOperador').value =
            d.codigo || '';

    });

    $('codigoOperador').addEventListener(
        'click', event => {

        event.target.select();

    });

    // ==========================================
    // CONFIRMAR OPERACIONES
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
            `¿Deseas ${verbo.toLowerCase()} este operador?`
            + (eliminar
                ? ' Esta acción es permanente.'
                : activar
                    ? ' Se habilitará su cuenta de acceso.'
                    : ' Se deshabilitará su cuenta de acceso.');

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
        ...$('listaOperadores').querySelectorAll(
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
            $('buscarOperador').value.trim()
        );

        const estado = $('filtroEstado').value;

        let visibles = 0;

        filas.forEach(fila => {

            const contenido = normalizar(
                fila.textContent
            );

            const visible =
                contenido.includes(texto)
                && (!estado ||
                    fila.dataset.estado === estado);

            fila.hidden = !visible;

            fila.classList.toggle(
                'd-none',
                !visible
            );

            if (visible) visibles++;

        });

        $('sinOperadores').hidden =
            visibles !== 0;

        $('sinOperadores').classList.toggle(
            'd-none',
            visibles !== 0
        );

    }

    $('buscarOperador').addEventListener(
        'input',
        filtrar
    );

    $('filtroEstado').addEventListener(
        'change',
        filtrar
    );

    filtrar();

});
