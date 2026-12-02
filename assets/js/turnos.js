
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    const $ = id => document.getElementById(id);

    const modal = $('modalTurno');
    const entrada = $('entradaTurno');
    const salida = $('salidaTurno');
    const tolerancia = $('toleranciaTurno');
    const falta = $('faltaTurno');
    const duracion = $('duracionTurno');

    // ==========================================
    // CONVERTIR HORARIOS A SEGUNDOS
    // ==========================================

    function convertirSegundos(hora) {

        const partes = hora.split(':').map(Number);

        return partes[0] * 3600
            + partes[1] * 60
            + (partes[2] || 0);

    }

    // ==========================================
    // CALCULAR DURACION DEL TURNO
    // ==========================================

    function calcularDuracion() {

        if (!entrada.value || !salida.value) {

            return 0;

        }

        const inicio = convertirSegundos(entrada.value);
        const final = convertirSegundos(salida.value);

        return (final - inicio + 86400) % 86400;

    }

    // ==========================================
    // VALIDAR HORARIOS Y TOLERANCIAS
    // ==========================================

    function validarTurno() {

        salida.setCustomValidity('');
        tolerancia.setCustomValidity('');
        falta.setCustomValidity('');

        const segundos = calcularDuracion();

        if (!entrada.value || !salida.value) {

            duracion.textContent = 'Selecciona los horarios.';

            return;

        }

        if (segundos === 0) {

            duracion.textContent =
                'La entrada y la salida no pueden ser iguales.';

            duracion.classList.remove('text-info');
            duracion.classList.add('text-danger');

            salida.setCustomValidity(
                'El turno debe tener una duración positiva.'
            );

            return;

        }

        const horas = Math.floor(segundos / 3600);

        const minutos = Math.floor(
            (segundos % 3600) / 60
        );

        const restantes = segundos % 60;

        const nocturno =
            convertirSegundos(salida.value)
            < convertirSegundos(entrada.value);

        duracion.classList.remove('text-danger');
        duracion.classList.add('text-info');

        duracion.textContent =
            `Duración: ${horas} h ${minutos} min ${restantes} s`
            + (nocturno
                ? ' | Salida al día siguiente'
                : '');

        const minutosTolerancia = Number(tolerancia.value);
        const minutosFalta = Number(falta.value);

        if (
            !Number.isInteger(minutosTolerancia)
            || minutosTolerancia < 0
        ) {

            tolerancia.setCustomValidity(
                'Introduce una tolerancia válida.'
            );

        }

        if (
            !Number.isInteger(minutosFalta)
            || minutosFalta <= minutosTolerancia
        ) {

            falta.setCustomValidity(
                'El límite de falta debe superar la tolerancia.'
            );

        } else if (minutosFalta * 60 >= segundos) {

            falta.setCustomValidity(
                'El límite de falta debe ser menor que la duración del turno.'
            );

        }

    }

    [entrada, salida, tolerancia, falta].forEach(campo => {

        campo.addEventListener('input', validarTurno);
        campo.addEventListener('change', validarTurno);

    });

    // ==========================================
    // CREAR Y EDITAR TURNOS
    // ==========================================

    modal.addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};

        const editar = Boolean(d.id);

        modal.querySelector('form').reset();

        $('tituloTurno').textContent =
            editar ? 'Editar turno' : 'Nuevo turno';

        $('accionTurno').value =
            editar ? 'editar' : 'crear';

        $('idTurno').value =
            editar ? d.id : '';

        $('nombreTurno').value =
            editar ? d.nombre : '';

        entrada.value =
            editar ? d.entrada : '06:00:00';

        salida.value =
            editar ? d.salida : '14:00:00';

        tolerancia.value =
            editar ? d.tolerancia : '10';

        falta.value =
            editar ? d.falta : '60';

        validarTurno();

    });

    // ==========================================
    // CONFIRMAR OPERACIONES
    // ==========================================

    $('modalConfirmarTurno').addEventListener(
        'show.bs.modal', event => {

        const d = event.relatedTarget?.dataset || {};

        const eliminar = d.accion === 'eliminar';
        const activar = d.estado !== 'Activo';

        const verbo = eliminar
            ? 'Eliminar'
            : activar
                ? 'Activar'
                : 'Desactivar';

        $('accionConfirmarTurno').value =
            d.accion || '';

        $('idConfirmarTurno').value =
            d.id || '';

        $('tituloConfirmarTurno').textContent =
            verbo + ' turno';

        $('mensajeConfirmarTurno').textContent =
            `¿Deseas ${verbo.toLowerCase()} el turno "${d.nombre || ''}"?`
            + (eliminar
                ? ' Esta acción es permanente.'
                : '');

        const boton = $('botonConfirmarTurno');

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
        ...$('listaTurnos').querySelectorAll(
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
            $('buscarTurno').value.trim()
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

        $('sinTurnos').hidden =
            visibles !== 0;

        $('sinTurnos').classList.toggle(
            'd-none',
            visibles !== 0
        );

    }

    $('buscarTurno').addEventListener(
        'input',
        filtrar
    );

    $('filtroEstado').addEventListener(
        'change',
        filtrar
    );

    validarTurno();
    filtrar();

});
