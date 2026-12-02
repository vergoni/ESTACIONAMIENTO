
document.addEventListener('DOMContentLoaded', () => {

    // Modal para editar espacios

    const modalEditar = new bootstrap.Modal(
        document.getElementById('modalEditarEspacio')
    );

    const botonesEditar = document.querySelectorAll(
        '.accion.editar'
    );

    botonesEditar.forEach(boton => {

        boton.addEventListener('click', () => {

            const id = boton.dataset.id;
            const numero = boton.dataset.numero;

            document.getElementById('editarId').value = id;

            document.getElementById('editarNumero').value = numero;

            modalEditar.show();

        });

    });

});

// CAMBIAR ESTADO DEL ESPACIO

document.addEventListener('DOMContentLoaded', () => {

    const modalEstado = new bootstrap.Modal(
        document.getElementById('modalEstadoEspacio')
    );

    const botones = document.querySelectorAll(
        '.accion.mantenimiento'
    );

    botones.forEach(boton => {

        boton.addEventListener('click', () => {

            const id = boton.dataset.id;
            const numero = boton.dataset.numero;
            const estado = boton.dataset.estado;

            const nuevoEstado = estado === 'Disponible'
                ? 'Mantenimiento'
                : 'Disponible';

            document.getElementById('estadoId').value = id;

            document.getElementById('nuevoEstado').value = nuevoEstado;

            document.getElementById('mensajeEstado').textContent =
                `¿Deseas cambiar el espacio ${numero} de ${estado} a ${nuevoEstado}?`;

            modalEstado.show();

        });

    });

});

// ELIMINAR ESPACIO

document.addEventListener('DOMContentLoaded', () => {

    const modalEliminar = new bootstrap.Modal(
        document.getElementById('modalEliminarEspacio')
    );

    const botones = document.querySelectorAll(
        '.accion.eliminar'
    );

    botones.forEach(boton => {

        boton.addEventListener('click', () => {

            const id = boton.dataset.id;
            const numero = boton.dataset.numero;

            document.getElementById('eliminarId').value = id;

            document.getElementById('mensajeEliminar').textContent =
                `¿Estas seguro de eliminar el espacio ${numero}?`;

            modalEliminar.show();

        });

    });

});
