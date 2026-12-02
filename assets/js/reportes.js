
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    const $ = id => document.getElementById(id);

    const aviso = $('avisoGraficas');
    const formulario = $('formReporte');

    const colores = [
        '#38bdf8',
        '#a78bfa',
        '#4ade80',
        '#fbbf24',
        '#f472b6',
        '#fb7185',
        '#22d3ee'
    ];

    const moneda = new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    });

    // ==========================================
    // VALIDAR FILTROS
    // ==========================================

    if (formulario) {

        formulario.addEventListener('submit', evento => {

            const desde = $('desde').value;
            const hasta = $('hasta').value;

            if (desde && hasta && desde > hasta) {

                evento.preventDefault();

                alert(
                    'La fecha inicial no puede ser '
                    + 'mayor que la fecha final.'
                );

                return;

            }

        });

    }

    ['rfc', 'placa', 'folio'].forEach(id => {

        const campo = $(id);

        if (campo) {

            campo.addEventListener('input', () => {

                campo.value = campo.value.toUpperCase();

            });

        }

    });

    // ==========================================
    // COMPROBAR CHART.JS
    // ==========================================

    if (typeof Chart === 'undefined') {

        aviso.textContent =
            'No se pudo cargar Chart.js. '
            + 'Comprueba tu conexión a internet.';

        aviso.classList.add('text-warning');

        return;

    }

    // ==========================================
    // OBTENER DATOS DE MYSQL
    // ==========================================

    let datos;

    try {

        datos = JSON.parse(
            $('datosReportes').textContent
        );

    } catch (error) {

        aviso.textContent =
            'No se pudieron cargar las estadísticas.';

        aviso.classList.add('text-danger');

        return;

    }

    // ==========================================
    // CONFIGURACION GENERAL
    // ==========================================

    Chart.defaults.color = '#94a3b8';

    Chart.defaults.borderColor =
        'rgba(148, 163, 184, 0.12)';

    Chart.defaults.font.family =
        'Segoe UI, Arial, sans-serif';

    Chart.defaults.animation.duration = 450;

    Chart.defaults.responsive = true;

    Chart.defaults.maintainAspectRatio = false;

    Chart.defaults.plugins.tooltip.backgroundColor =
        '#101827';

    Chart.defaults.plugins.tooltip.titleColor =
        '#e2e8f0';

    Chart.defaults.plugins.tooltip.bodyColor =
        '#e2e8f0';

    Chart.defaults.plugins.tooltip.padding = 12;

    Chart.defaults.plugins.tooltip.cornerRadius = 8;

    // ==========================================
    // GRAFICAS SIN DATOS
    // ==========================================

    const sinDatos = {

        id: 'sinDatos',

        afterDraw(grafica) {

            const valores =
                grafica.data.datasets[0]?.data || [];

            if (valores.some(v => Number(v) > 0)) {
                return;
            }

            const area = grafica.chartArea;

            if (!area) return;

            const ctx = grafica.ctx;

            ctx.save();

            ctx.fillStyle = '#94a3b8';
            ctx.font = '14px Segoe UI';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';

            ctx.fillText(
                'Sin datos disponibles',
                (area.left + area.right) / 2,
                (area.top + area.bottom) / 2
            );

            ctx.restore();

        }

    };

    Chart.register(sinDatos);

    // ==========================================
    // GRAFICA 1: INGRESOS POR DIA
    // ==========================================

    const ingresos = Array.isArray(datos.ingresos)
        ? datos.ingresos
        : [];

    const canvasIngresos = $('graficaIngresos');

    if (canvasIngresos) {

        const ctx = canvasIngresos.getContext('2d');

        const degradado = ctx.createLinearGradient(
            0, 0, 0, 280
        );

        degradado.addColorStop(0, '#38bdf8');
        degradado.addColorStop(1, '#075985');

        new Chart(ctx, {

            type: 'bar',

            data: {

                labels: ingresos.map(r => {

                    const partes = r.fecha.split('-');

                    return partes[2] + '/' + partes[1]
                        + '/' + partes[0];

                }),

                datasets: [{

                    label: 'Ingresos',

                    data: ingresos.map(
                        r => Number(r.total)
                    ),

                    backgroundColor: degradado,

                    borderColor: '#38bdf8',

                    borderWidth: 1,

                    borderRadius: 7,

                    maxBarThickness: 42

                }]

            },

            options: {

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {

                        callbacks: {

                            label: contexto =>
                                'Ingresos: ' +
                                moneda.format(contexto.raw)

                        }

                    }

                },

                scales: {

                    x: {

                        grid: {
                            display: false
                        },

                        ticks: {
                            maxTicksLimit: 10
                        }

                    },

                    y: {

                        beginAtZero: true,

                        ticks: {

                            callback: valor =>
                                moneda.format(valor)

                        }

                    }

                }

            }

        });

    }

    // ==========================================
    // FUNCION PARA GRAFICAS CIRCULARES
    // ==========================================

    function graficaCircular(
        id,
        registros,
        mapaColores,
        mapaEtiquetas = {}
    ) {

        const canvas = $(id);

        if (!canvas) return;

        const filas = Array.isArray(registros)
            ? registros
            : [];

        new Chart(canvas, {

            type: 'doughnut',

            data: {

                labels: filas.map(r =>
                    mapaEtiquetas[r.etiqueta]
                    || r.etiqueta
                ),

                datasets: [{

                    data: filas.map(
                        r => Number(r.cantidad)
                    ),

                    backgroundColor: filas.map(
                        (r, i) =>
                            mapaColores[r.etiqueta]
                            || colores[i % colores.length]
                    ),

                    borderColor: '#101827',

                    borderWidth: 4,

                    hoverOffset: 5

                }]

            },

            options: {

                cutout: '68%',

                layout: {
                    padding: 8
                },

                plugins: {

                    legend: {

                        position: 'bottom',

                        labels: {

                            padding: 18,

                            usePointStyle: true,

                            pointStyle: 'circle'

                        }

                    },

                    tooltip: {

                        callbacks: {

                            label: contexto => {

                                const total =
                                    contexto.dataset.data
                                        .reduce(
                                            (a, b) =>
                                                a + Number(b),
                                            0
                                        );

                                const valor =
                                    Number(contexto.raw);

                                const porcentaje = total
                                    ? (valor / total * 100)
                                        .toFixed(1)
                                    : '0.0';

                                return contexto.label
                                    + ': ' + valor
                                    + ' (' + porcentaje + '%)';

                            }

                        }

                    }

                }

            }

        });

    }

    // ==========================================
    // GRAFICA 2: TIPOS DE CLIENTES
    // ==========================================

    graficaCircular(

        'graficaClientes',

        datos.clientes,

        {
            Anonimo: '#38bdf8',
            Pensionado: '#a78bfa'
        },

        {
            Anonimo: 'Anónimo',
            Pensionado: 'Pensionado'
        }

    );

    // ==========================================
    // GRAFICA 3: TIPOS DE VEHICULOS
    // ==========================================

    const vehiculos = Array.isArray(datos.vehiculos)
        ? datos.vehiculos
        : [];

    const canvasVehiculos = $('graficaVehiculos');

    if (canvasVehiculos) {

        new Chart(canvasVehiculos, {

            type: 'bar',

            data: {

                labels: vehiculos.map(r => r.etiqueta),

                datasets: [{

                    label: 'Registros',

                    data: vehiculos.map(
                        r => Number(r.cantidad)
                    ),

                    backgroundColor: vehiculos.map(
                        (r, i) =>
                            colores[i % colores.length]
                    ),

                    borderRadius: 7,

                    maxBarThickness: 32

                }]

            },

            options: {

                indexAxis: 'y',

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    x: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }

                    },

                    y: {

                        grid: {
                            display: false
                        }

                    }

                }

            }

        });

    }

    // ==========================================
    // GRAFICA 4: OCUPACION
    // ==========================================

    graficaCircular(

        'graficaOcupacion',

        datos.ocupacion,

        {
            Disponible: '#4ade80',
            Ocupado: '#fb7185',
            Mantenimiento: '#fbbf24'
        }

    );

    aviso.textContent =
        'Estadísticas generadas con los datos del sistema.';

});
