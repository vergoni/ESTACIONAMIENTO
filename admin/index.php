
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

verificarRol('Administrador');

// Consultar espacios
$espacios = $pdo->query(
    "SELECT * FROM espacios ORDER BY numero"
)->fetchAll();

$totalEspacios = count($espacios);
$disponibles = 0;
$ocupados = 0;
$mantenimiento = 0;

foreach ($espacios as $espacio) {

    switch ($espacio['estado']) {

        case 'Disponible':
            $disponibles++;
            break;

        case 'Ocupado':
            $ocupados++;
            break;

        case 'Mantenimiento':
            $mantenimiento++;
            break;
    }
}

// Ingresos del dia
$ingresos = $pdo->query(
    "SELECT COALESCE(SUM(monto), 0)
     FROM pagos
     WHERE DATE(fecha_pago) = CURDATE()
     AND estado = 'Pagado'"
)->fetchColumn();

// Operadores activos
$operadores = $pdo->query(
    "SELECT COUNT(*) FROM operadores
     WHERE estado = 'Activo'"
)->fetchColumn();

// Porcentaje de ocupacion
$ocupacion = $totalEspacios > 0
    ? round(($ocupados / $totalEspacios) * 100)
    : 0;

// Registros recientes
$registros = $pdo->query(
    "SELECT r.folio, v.placa, e.numero,
            r.entrada, r.estado_registro
     FROM registros r
     INNER JOIN vehiculos v
        ON r.id_vehiculo = v.id_vehiculo
     INNER JOIN espacios e
        ON r.id_espacio = e.id_espacio
     ORDER BY r.entrada DESC
     LIMIT 5"
)->fetchAll();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>ONI ESTACIONAMIENTO | Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">


<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head>

<body>

    <?php require '../includes/sidebar.php'; ?>

    <main class="main-content">

        <?php require '../includes/header.php'; ?>

        <div class="dashboard-content">

            <div class="welcome-section">

                <div class="section-tag">
                    <i class="bi bi-activity"></i>
                    CENTRO DE CONTROL
                </div>

                <h1>Panel de control</h1>

                <p>
                    Bienvenido,
                    <?= htmlspecialchars($_SESSION['nombre']) ?>.
                    Este es el estado actual del estacionamiento.
                </p>

            </div>

            <!-- TARJETAS ESTADISTICAS -->

            <div class="row g-3 mb-4">

                <div class="col-xl-3 col-md-6">

                    <div class="stat-card green">

                        <i class="bi bi-p-square stat-icon"></i>

                        <span>Espacios disponibles</span>

                        <h2><?= $disponibles ?></h2>

                        <small>Listos para recibir vehículos</small>

                    </div>

                </div>

                <div class="col-xl-3 col-md-6">

                    <div class="stat-card blue">

                        <i class="bi bi-car-front stat-icon"></i>

                        <span>Espacios ocupados</span>

                        <h2><?= $ocupados ?></h2>

                        <small>Vehículos estacionados</small>

                    </div>

                </div>

                <div class="col-xl-3 col-md-6">

                    <div class="stat-card yellow">

                        <i class="bi bi-wallet2 stat-icon"></i>

                        <span>Ingresos del día</span>

                        <h2>$<?= number_format($ingresos, 2) ?></h2>

                        <small>Pagos registrados hoy</small>

                    </div>

                </div>

                <div class="col-xl-3 col-md-6">

                    <div class="stat-card purple">

                        <i class="bi bi-people stat-icon"></i>

                        <span>Operadores activos</span>

                        <h2><?= $operadores ?></h2>

                        <small>Cuentas habilitadas</small>

                    </div>

                </div>

            </div>

            <div class="row g-3 mb-4">

                <!-- MAPA DEL ESTACIONAMIENTO -->

                <div class="col-xl-8">

                    <section class="panel">

                        <div class="panel-heading">

                            <h5>
                                <i class="bi bi-grid-3x3-gap"></i>
                                Mapa del estacionamiento
                            </h5>

                            <span class="live-label">
                                Estado actual
                            </span>

                        </div>

                        <div class="parking-grid">

                            <?php foreach ($espacios as $espacio): ?>

                                <div class="parking-space <?= strtolower($espacio['estado']) ?>">

                                    <span>
                                        <?= htmlspecialchars($espacio['numero']) ?>
                                    </span>

                                    <?php if ($espacio['estado'] === 'Ocupado'): ?>

                                        <i class="bi bi-car-front-fill"></i>

                                    <?php elseif ($espacio['estado'] === 'Mantenimiento'): ?>

                                        <i class="bi bi-tools"></i>

                                    <?php else: ?>

                                        <i class="bi bi-p-square"></i>

                                    <?php endif; ?>

                                    <small>
                                        <?= htmlspecialchars($espacio['estado']) ?>
                                    </small>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <div class="parking-legend">

                            <span class="legend-green">
                                Disponible
                            </span>

                            <span class="legend-blue">
                                Ocupado
                            </span>

                            <span class="legend-yellow">
                                Mantenimiento
                            </span>

                        </div>

                    </section>

                </div>

                <!-- OCUPACION -->

                <div class="col-xl-4">

                    <section class="panel">

                        <div class="panel-heading">

                            <h5>
                                <i class="bi bi-pie-chart"></i>
                                Ocupación
                            </h5>

                        </div>

                        <div class="occupation-ring"
                             style="--ocupacion: <?= $ocupacion ?>%">

                            <div class="ring-center">

                                <h2><?= $ocupacion ?>%</h2>

                                <small>Ocupación actual</small>

                            </div>

                        </div>

                        <div class="occupation-details">

                            <p>
                                Total de espacios
                                <strong><?= $totalEspacios ?></strong>
                            </p>

                            <p>
                                Disponibles
                                <strong><?= $disponibles ?></strong>
                            </p>

                            <p>
                                Ocupados
                                <strong><?= $ocupados ?></strong>
                            </p>

                            <p>
                                Mantenimiento
                                <strong><?= $mantenimiento ?></strong>
                            </p>

                        </div>

                    </section>

                </div>

            </div>

            <!-- REGISTROS RECIENTES -->

            <section class="panel">

                <div class="panel-heading">

                    <h5>
                        <i class="bi bi-clock-history"></i>
                        Registros recientes
                    </h5>

                </div>

                <div class="table-responsive">

                    <table class="table table-dark align-middle">

                        <thead>

                            <tr>
                                <th>Folio</th>
                                <th>Placa</th>
                                <th>Espacio</th>
                                <th>Entrada</th>
                                <th>Estado</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (empty($registros)): ?>

                                <tr>

                                    <td colspan="5"
                                        class="text-center py-5">

                                        <i class="bi bi-inbox fs-2"></i>

                                        <p class="mt-2 mb-0">
                                            No hay registros todavía.
                                        </p>

                                    </td>

                                </tr>

                            <?php else: ?>

                                <?php foreach ($registros as $registro): ?>

                                    <tr>

                                        <td><?= htmlspecialchars($registro['folio']) ?></td>

                                        <td><?= htmlspecialchars($registro['placa']) ?></td>

                                        <td><?= htmlspecialchars($registro['numero']) ?></td>

                                        <td><?= htmlspecialchars($registro['entrada']) ?></td>

                                        <td><?= htmlspecialchars($registro['estado_registro']) ?></td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

            <footer class="dashboard-footer">

                ONI ESTACIONAMIENTO © 2026 |
                Sistema inteligente de estacionamiento

            </footer>

        </div>

    </main>

    <script src="../assets/js/dashboard.js"></script>

<script src="../assets/js/oni-dust.js?v=31" defer></script></body>

</html>
