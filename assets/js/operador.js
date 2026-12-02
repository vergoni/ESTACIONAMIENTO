
/* ==========================================
   ONI ESTACIONAMIENTO - PANEL DE OPERADORES
   ========================================== */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {

        const $ = (id) => document.getElementById(id);

        /* ==================================
           RELOJ DEL OPERADOR
           ================================== */

        const reloj = $('reloj');

        function actualizarReloj() {
            if (!reloj) return;

            reloj.textContent = new Date().toLocaleTimeString(
                'es-MX',
                {
                    timeZone: 'America/Mexico_City',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                }
            );
        }

        if (reloj) {
            actualizarReloj();
            setInterval(actualizarReloj, 1000);
        }

        /* ==================================
           MENÚ LATERAL
           ================================== */

        const sidebar = $('sidebar');
        const menuToggle = $('menuToggle');

        if (sidebar && menuToggle) {

            const actualizarMenu = () => {
                const abierto =
                    sidebar.classList.contains('active') ||
                    sidebar.classList.contains('show') ||
                    sidebar.classList.contains('open');

                menuToggle.setAttribute(
                    'aria-expanded',
                    String(abierto)
                );
            };

            const observer = new MutationObserver(actualizarMenu);

            observer.observe(sidebar, {
                attributes: true,
                attributeFilter: ['class']
            });

            actualizarMenu();
        }

        /* ==================================
           VALIDACIÓN DE ASISTENCIA
           ================================== */

        const formAsistencia = $('formAsistencia');
        const codigoAsistencia = $('codigoAsistencia');

        if (formAsistencia && codigoAsistencia) {

            codigoAsistencia.addEventListener('input', () => {
                codigoAsistencia.value =
                    codigoAsistencia.value
                        .trim()
                        .toLowerCase();

                codigoAsistencia.setCustomValidity('');
            });

            formAsistencia.addEventListener('submit', (e) => {

                const codigo =
                    codigoAsistencia.value.trim().toLowerCase();

                if (!/^[a-f0-9]{48}$/.test(codigo)) {
                    e.preventDefault();

                    codigoAsistencia.setCustomValidity(
                        'Introduce un código QR válido de 48 caracteres.'
                    );

                    codigoAsistencia.reportValidity();
                    return;
                }

                codigoAsistencia.value = codigo;

                const accion = formAsistencia.querySelector(
                    '[name="accion"]'
                )?.value;

                const mensaje = accion === 'salida'
                    ? '¿Confirmas la salida de tu turno laboral?'
                    : '¿Confirmas la entrada a tu turno laboral?';

                if (!window.confirm(mensaje)) {
                    e.preventDefault();
                }
            });
        }

        /* ==================================
           VALIDACIÓN DE REPORTES
           ================================== */

        const formReporte = $('formReporte');
        const desde = $('desde');
        const hasta = $('hasta');

        if (formReporte && desde && hasta) {

            function validarFechas() {

                hasta.setCustomValidity('');

                if (desde.value && hasta.value) {

                    if (desde.value > hasta.value) {

                        hasta.setCustomValidity(
                            'La fecha final no puede ser anterior a la inicial.'
                        );

                        return false;
                    }
                }

                return true;
            }

            desde.addEventListener('change', validarFechas);
            hasta.addEventListener('change', validarFechas);

            formReporte.addEventListener('submit', (e) => {

                if (!validarFechas()) {
                    e.preventDefault();
                    hasta.reportValidity();
                }
            });
        }

        /* ==================================
           EVITAR ENVÍOS DUPLICADOS
           ================================== */

        document.querySelectorAll('form').forEach((form) => {

            const metodo =
                (form.getAttribute('method') || 'get')
                    .toLowerCase();

            if (metodo !== 'post') return;

            form.addEventListener('submit', (e) => {

                if (e.defaultPrevented) return;

                if (form.dataset.enviando === 'true') {
                    e.preventDefault();
                    return;
                }

                form.dataset.enviando = 'true';

                const boton = e.submitter ||
                    form.querySelector('[type="submit"]');

                if (boton) {

                    setTimeout(() => {

                        boton.disabled = true;

                        boton.innerHTML = `
                            <span class="spinner-border
                                spinner-border-sm me-2"
                                aria-hidden="true">
                            </span>
                            Procesando...
                        `;

                    }, 0);
                }
            });
        });

        /* ==================================
           ALERTAS AUTOMÁTICAS
           ================================== */

        document.querySelectorAll('.alert-success')
            .forEach((alerta) => {

                setTimeout(() => {

                    if (!alerta.isConnected) return;

                    if (window.bootstrap?.Alert) {
                        bootstrap.Alert
                            .getOrCreateInstance(alerta)
                            .close();
                    } else {
                        alerta.remove();
                    }

                }, 6500);
            });

        /* ==================================
           RESTAURAR FORMULARIOS
           ================================== */

        window.addEventListener('pageshow', (e) => {

            if (e.persisted) {
                window.location.reload();
            }
        });

        console.info(
            '%c ONI ESTACIONAMIENTO | Panel operativo activo ',
            'background:#101827;color:#38bdf8;' +
            'padding:8px;font-weight:bold;'
        );

    });

})();
