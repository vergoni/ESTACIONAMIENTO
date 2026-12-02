
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    const $ = id => document.getElementById(id);

    const activar = $('activarCamara');
    const detener = $('detenerCamara');
    const archivo = $('imagenQr');
    const estado = $('estadoEscaner');
    const escenario = $('scannerStage');
    const placeholder = $('scannerPlaceholder');
    const resultado = $('resultadoQr');
    const textoResultado = $('textoResultado');
    const consultar = $('consultarTicket');
    const codigoManual = $('codigoManual');

    let lector = null;
    let camaraActiva = false;
    let ocupado = false;
    let detectado = false;

    // ==========================================
    // ESTADO DEL ESCANER
    // ==========================================

    function mensaje(texto, tipo = 'info') {

        estado.textContent = texto;

        estado.classList.remove(
            'text-info',
            'text-success',
            'text-danger',
            'text-warning'
        );

        estado.classList.add('text-' + tipo);

    }

    function mostrar(elemento, visible) {

        elemento.hidden = !visible;

        elemento.classList.toggle(
            'd-none',
            !visible
        );

    }

    function actualizarControles() {

        activar.disabled =
            ocupado || camaraActiva || !lector;

        detener.disabled =
            ocupado || !camaraActiva;

        archivo.disabled =
            ocupado || camaraActiva || !lector;

    }

    function limpiarResultado() {

        mostrar(resultado, false);
        mostrar(consultar, false);

        consultar.removeAttribute('href');

        textoResultado.textContent = '';

        detectado = false;

    }

    // ==========================================
    // EXTRAER CODIGO DE VALIDACION
    // ==========================================

    function extraerCodigo(texto) {

        texto = String(texto || '').trim();

        const patron = /^[a-fA-F0-9]{64}$/;

        // CODIGO DIRECTO

        if (patron.test(texto)) {

            return texto.toLowerCase();

        }

        // CODIGO CONTENIDO EN UNA URL

        try {

            const url = new URL(texto);

            if (
                !['http:', 'https:'].includes(url.protocol)
            ) {

                return null;

            }

            if (
                !url.pathname.endsWith('/validar_ticket.php')
            ) {

                return null;

            }

            const codigo = url.searchParams.get('codigo');

            if (codigo && patron.test(codigo)) {

                return codigo.toLowerCase();

            }

        } catch (error) {

            return null;

        }

        return null;

    }

    // ==========================================
    // DETENER CAMARA
    // ==========================================

    async function detenerEscaneo() {

        if (!lector || !camaraActiva) return;

        ocupado = true;

        actualizarControles();

        try {

            await lector.stop();

            camaraActiva = false;

            lector.clear();

            escenario.classList.remove(
                'escaneando',
                'scanning',
                'active'
            );

            mostrar(placeholder, true);

        } catch (error) {

            mensaje(
                'No se pudo detener la cámara.',
                'danger'
            );

        } finally {

            ocupado = false;

            actualizarControles();

        }

    }

    // ==========================================
    // PROCESAR CODIGO QR
    // ==========================================

    async function procesarQr(texto) {

        if (detectado) return;

        detectado = true;

        const codigo = extraerCodigo(texto);

        await detenerEscaneo();

        mostrar(resultado, true);

        if (!codigo) {

            mensaje(
                'Código QR no reconocido.',
                'danger'
            );

            textoResultado.textContent =
                'El código no tiene el formato '
                + 'de un comprobante ONI ESTACIONAMIENTO.';

            mostrar(consultar, false);

            return;

        }

        // CONSTRUIR URL LOCAL SEGURA

        const url = new URL(
            '../validar_ticket.php',
            window.location.href
        );

        url.searchParams.set(
            'codigo',
            codigo
        );

        codigoManual.value = codigo;

        consultar.href = url.toString();

        textoResultado.textContent =
            'Código detectado correctamente. '
            + 'Consulta el comprobante para verificar '
            + 'su existencia y estado en MySQL.';

        mostrar(consultar, true);

        mensaje(
            '¡Código QR leído correctamente!',
            'success'
        );

    }

    // ==========================================
    // ACTIVAR CAMARA
    // ==========================================

    activar.addEventListener('click', async () => {

        if (!lector || ocupado || camaraActiva) return;

        limpiarResultado();

        ocupado = true;

        actualizarControles();

        mensaje('Solicitando acceso a la cámara...');

        mostrar(placeholder, false);

        try {

            lector.clear();

            await lector.start(

                {
                    facingMode: 'environment'
                },

                {
                    fps: 10,

                    qrbox: (ancho, alto) => {

                        const lado = Math.floor(
                            Math.min(ancho, alto) * 0.75
                        );

                        return {
                            width: lado,
                            height: lado
                        };

                    }
                },

                texto => {

                    if (camaraActiva && !ocupado) {

                        procesarQr(texto);

                    }

                },

                () => {
                    // Continuar buscando el QR.
                }

            );

            camaraActiva = true;

            escenario.classList.add(
                'escaneando',
                'scanning'
            );

            mensaje(
                'Coloca el código QR frente a la cámara.'
            );

        } catch (error) {

            camaraActiva = false;

            mostrar(placeholder, true);

            mensaje(
                'No se pudo activar la cámara. '
                + 'Revisa los permisos del navegador '
                + 'o carga una imagen del QR.',
                'danger'
            );

        } finally {

            ocupado = false;

            actualizarControles();

        }

    });

    // ==========================================
    // BOTON DETENER CAMARA
    // ==========================================

    detener.addEventListener('click', async () => {

        await detenerEscaneo();

        if (!camaraActiva) {

            mensaje('Cámara detenida.');

        }

    });

    // ==========================================
    // ESCANEAR IMAGEN PNG O JPG
    // ==========================================

    archivo.addEventListener('change', async () => {

        const imagen = archivo.files[0];

        if (!imagen || !lector || ocupado) return;

        limpiarResultado();

        const formatos = [
            'image/png',
            'image/jpeg'
        ];

        if (!formatos.includes(imagen.type)) {

            mensaje(
                'Selecciona una imagen PNG o JPG.',
                'warning'
            );

            archivo.value = '';

            return;

        }

        if (imagen.size > 10 * 1024 * 1024) {

            mensaje(
                'La imagen no debe superar los 10 MB.',
                'warning'
            );

            archivo.value = '';

            return;

        }

        ocupado = true;

        actualizarControles();

        mostrar(placeholder, false);

        mensaje('Analizando imagen...');

        try {

            lector.clear();

            const texto = await lector.scanFile(
                imagen,
                true
            );

            await procesarQr(texto);

        } catch (error) {

            mensaje(
                'No se encontró un QR legible. '
                + 'Intenta con una imagen más clara.',
                'danger'
            );

            mostrar(placeholder, true);

            try {

                lector.clear();

            } catch (error) {
                // No requiere otra acción.
            }

        } finally {

            ocupado = false;

            archivo.value = '';

            actualizarControles();

        }

    });

    // ==========================================
    // CODIGO MANUAL
    // ==========================================

    codigoManual.addEventListener('input', () => {

        codigoManual.value = codigoManual.value
            .trim()
            .toLowerCase();

    });

    // ==========================================
    // LIBERAR CAMARA AL SALIR
    // ==========================================

    window.addEventListener('pagehide', () => {

        if (lector && camaraActiva) {

            lector.stop().catch(() => {});

        }

    });

    // ==========================================
    // INICIALIZAR BIBLIOTECA QR
    // ==========================================

    if (typeof Html5Qrcode === 'undefined') {

        mensaje(
            'No se pudo cargar la biblioteca QR. '
            + 'Comprueba tu conexión a internet.',
            'danger'
        );

        actualizarControles();

        return;

    }

    try {

        lector = new Html5Qrcode('lectorQr');

        mensaje(
            'Selecciona una opción para comenzar.'
        );

    } catch (error) {

        mensaje(
            'No se pudo inicializar el escáner.',
            'danger'
        );

    }

    actualizarControles();

});
