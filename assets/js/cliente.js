/* =====================================================
   ONI ESTACIONAMIENTO - PANEL DEL CLIENTE
   Archivo: cliente.js
===================================================== */

(() => {
    "use strict";

    document.addEventListener("DOMContentLoaded", () => {

        const $ = (id) => document.getElementById(id);

        /* =============================================
           1. RELOJ DEL SISTEMA
        ============================================= */

        const reloj = $("reloj");

        function actualizarReloj() {
            if (!reloj) return;

            reloj.textContent = new Date().toLocaleTimeString(
                "es-MX",
                {
                    timeZone: "America/Mexico_City",
                    hour: "2-digit",
                    minute: "2-digit",
                    second: "2-digit",
                    hour12: false
                }
            );
        }

        actualizarReloj();
        setInterval(actualizarReloj, 1000);


        /* =============================================
           2. CONTADORES DE ESTACIONAMIENTO
        ============================================= */

        const contadores = Array.from(
            document.querySelectorAll(
                ".cliente-contador[data-restante]"
            )
        ).map(elemento => ({
            elemento,
            limite: Date.now() +
                Math.max(
                    0,
                    Number(elemento.dataset.restante) || 0
                ) * 1000
        }));

        function formatoTiempo(segundos) {

            segundos = Math.max(0, Math.ceil(segundos));

            const horas = Math.floor(segundos / 3600);
            const minutos = Math.floor(
                (segundos % 3600) / 60
            );
            const segundosRestantes = segundos % 60;

            return [horas, minutos, segundosRestantes]
                .map(numero =>
                    String(numero).padStart(2, "0")
                )
                .join(":");
        }

        function actualizarContadores() {

            contadores.forEach(({ elemento, limite }) => {

                const restante = Math.max(
                    0,
                    Math.ceil((limite - Date.now()) / 1000)
                );

                elemento.textContent =
                    formatoTiempo(restante);

                elemento.classList.toggle(
                    "text-danger",
                    restante === 0
                );

                elemento.classList.toggle(
                    "text-warning",
                    restante > 0 && restante <= 600
                );

                elemento.classList.toggle(
                    "text-success",
                    restante > 600
                );

                elemento.title = restante === 0
                    ? "Tiempo contratado agotado"
                    : "Tiempo contratado restante";
            });
        }

        actualizarContadores();

        if (contadores.length > 0) {
            setInterval(actualizarContadores, 1000);
        }


        /* =============================================
           3. NOTIFICACIONES
        ============================================= */

        function notificar(mensaje, tipo = "success") {

            let contenedor = $("notificacionesCliente");

            if (!contenedor) {

                contenedor = document.createElement("div");

                contenedor.id = "notificacionesCliente";

                contenedor.className =
                    "position-fixed bottom-0 end-0 p-3";

                contenedor.style.zIndex = "1090";

                contenedor.setAttribute(
                    "aria-live",
                    "polite"
                );

                document.body.appendChild(contenedor);
            }

            const aviso = document.createElement("div");

            aviso.className =
                `alert alert-${tipo} shadow mb-2`;

            aviso.textContent = mensaje;

            contenedor.appendChild(aviso);

            setTimeout(() => {
                aviso.remove();
            }, 3500);
        }


        /* =============================================
           4. COPIAR CREDENCIAL PERSONAL
        ============================================= */

        const codigoCredencial = $("codigoCredencial");

        if (codigoCredencial) {

            const botonCopiar =
                document.createElement("button");

            botonCopiar.type = "button";

            botonCopiar.className =
                "btn btn-outline-info mt-3";

            botonCopiar.innerHTML =
                '<i class="bi bi-clipboard"></i> Copiar código';

            codigoCredencial.insertAdjacentElement(
                "afterend",
                botonCopiar
            );

            codigoCredencial.addEventListener(
                "click",
                () => codigoCredencial.select()
            );

            botonCopiar.addEventListener(
                "click",
                async () => {

                    try {

                        if (!navigator.clipboard) {
                            throw new Error(
                                "Portapapeles no disponible"
                            );
                        }

                        await navigator.clipboard.writeText(
                            codigoCredencial.value
                        );

                        notificar(
                            "Código copiado correctamente."
                        );

                    } catch {

                        codigoCredencial.focus();
                        codigoCredencial.select();

                        notificar(
                            "Presiona Ctrl + C para copiar.",
                            "info"
                        );
                    }
                }
            );
        }


        /* =============================================
           5. VALIDACIÓN DE CREDENCIAL QR
        ============================================= */

        const codigoCliente = $("codigoCliente");

        if (codigoCliente) {

            codigoCliente.addEventListener(
                "input",
                () => {

                    codigoCliente.value =
                        codigoCliente.value
                            .trim()
                            .toLowerCase();

                    const valido =
                        /^[a-f0-9]{48}$/.test(
                            codigoCliente.value
                        );

                    codigoCliente.classList.toggle(
                        "is-valid",
                        valido
                    );

                    codigoCliente.classList.toggle(
                        "is-invalid",
                        codigoCliente.value.length > 0 &&
                        !valido
                    );
                }
            );
        }


        /* =============================================
           6. VALIDACIÓN DE NUEVAS ESTANCIAS
        ============================================= */

        const formEstacionamiento =
            $("formEstacionamiento");

        const horasEstancia = $("horasEstancia");

        if (formEstacionamiento) {

            formEstacionamiento.addEventListener(
                "submit",
                evento => {

                    const horas = Number(
                        horasEstancia?.value
                    );

                    const codigo =
                        codigoCliente?.value
                            .trim()
                            .toLowerCase() || "";

                    if (
                        !Number.isInteger(horas) ||
                        horas < 1 ||
                        horas > 8760
                    ) {

                        evento.preventDefault();

                        notificar(
                            "Introduce una cantidad válida de horas.",
                            "warning"
                        );

                        horasEstancia?.focus();

                        return;
                    }

                    if (!/^[a-f0-9]{48}$/.test(codigo)) {

                        evento.preventDefault();

                        notificar(
                            "Escanea o introduce tu credencial.",
                            "warning"
                        );

                        codigoCliente?.focus();

                        return;
                    }

                    codigoCliente.value = codigo;
                }
            );
        }


        /* =============================================
           7. VALIDACIÓN DE FECHAS DEL HISTORIAL
        ============================================= */

        const formHistorial = $("formHistorial");
        const desde = $("desde");
        const hasta = $("hasta");

        function validarFechas() {

            if (!desde || !hasta) return true;

            const valido =
                !desde.value ||
                !hasta.value ||
                desde.value <= hasta.value;

            hasta.setCustomValidity(
                valido
                    ? ""
                    : "La fecha final no puede ser anterior a la inicial."
            );

            return valido;
        }

        desde?.addEventListener("change", validarFechas);
        hasta?.addEventListener("change", validarFechas);

        if (formHistorial) {

            formHistorial.addEventListener(
                "submit",
                evento => {

                    if (!validarFechas()) {

                        evento.preventDefault();

                        hasta.reportValidity();

                        notificar(
                            "Revisa el intervalo de fechas.",
                            "warning"
                        );
                    }
                }
            );
        }


        /* =============================================
           8. EVITAR ENVÍOS DUPLICADOS
        ============================================= */

        document.querySelectorAll("form").forEach(form => {

            if (form.method.toLowerCase() !== "post") {
                return;
            }

            form.addEventListener("submit", evento => {

                if (evento.defaultPrevented) return;

                if (form.dataset.enviando === "true") {

                    evento.preventDefault();

                    return;
                }

                form.dataset.enviando = "true";

                const botones = form.querySelectorAll(
                    'button[type="submit"], input[type="submit"]'
                );

                setTimeout(() => {

                    if (evento.defaultPrevented) {

                        delete form.dataset.enviando;

                        return;
                    }

                    botones.forEach(boton => {

                        boton.dataset.bloqueadoCliente = "true";

                        boton.disabled = true;

                        if (boton.tagName === "BUTTON") {

                            boton.dataset.textoOriginal =
                                boton.innerHTML;

                            boton.innerHTML = `
                                <span class="spinner-border
                                    spinner-border-sm me-2"
                                    aria-hidden="true">
                                </span>
                                Procesando...
                            `;
                        }
                    });

                }, 0);
            });
        });


        /* =============================================
           9. RESTAURAR BOTONES AL REGRESAR
        ============================================= */

        window.addEventListener("pageshow", () => {

            document.querySelectorAll(
                "form[data-enviando]"
            ).forEach(form => {

                delete form.dataset.enviando;
            });

            document.querySelectorAll(
                '[data-bloqueado-cliente="true"]'
            ).forEach(boton => {

                boton.disabled = false;

                if (boton.dataset.textoOriginal) {

                    boton.innerHTML =
                        boton.dataset.textoOriginal;

                    delete boton.dataset.textoOriginal;
                }

                delete boton.dataset.bloqueadoCliente;
            });

            actualizarContadores();
        });


        /* =============================================
           10. INICIALIZAR TOOLTIPS DE BOOTSTRAP
        ============================================= */

        if (window.bootstrap?.Tooltip) {

            document.querySelectorAll(
                '[data-bs-toggle="tooltip"]'
            ).forEach(elemento => {

                bootstrap.Tooltip.getOrCreateInstance(
                    elemento
                );
            });
        }


        console.log(
            "ONI ESTACIONAMIENTO | Panel del cliente inicializado"
        );

    });

})();