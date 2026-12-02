
document.addEventListener('DOMContentLoaded', () => {

    const reloj = document.getElementById('reloj');
    const menuToggle = document.getElementById('menuToggle');

    // Reloj digital

    function actualizarReloj() {

        const hora = new Date().toLocaleTimeString('es-MX', {
            timeZone: 'America/Mexico_City',
            hour12: false,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });

        if (reloj) {
            reloj.textContent = hora;
        }
    }

    actualizarReloj();

    setInterval(actualizarReloj, 1000);

    // Menu lateral plegable

    if (menuToggle) {

        menuToggle.addEventListener('click', () => {

            if (window.innerWidth <= 992) {

                document.body.classList.toggle('sidebar-open');

            } else {

                document.body.classList.toggle('sidebar-collapsed');

            }

        });

    }

});
