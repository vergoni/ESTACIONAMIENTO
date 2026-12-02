
<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">
        <h2>ONI <span>ESTACIONAMIENTO</span></h2>
        <small>ADMINISTRACIÓN</small>
    </div>

    <div class="menu-title">
        MENÚ PRINCIPAL
    </div>

    <?php

    $menu = [
        ['Dashboard', 'bi-grid-1x2-fill', 'index.php'],
        ['Registros', 'bi-car-front', 'registros.php'],
        ['Espacios', 'bi-p-square', 'espacios.php'],
        ['Clientes', 'bi-people', 'clientes.php'],
        ['Operadores', 'bi-person-badge', 'operadores.php'],
        ['Turnos', 'bi-clock', 'turnos.php'],
        ['Tarifas', 'bi-cash-stack', 'tarifas.php'],
        ['Descuentos', 'bi-percent', 'descuentos.php'],
        ['Escáner QR', 'bi-qr-code-scan', 'escaner.php'],
        ['Reportes', 'bi-bar-chart', 'reportes.php'],
        ['Bitácora', 'bi-journal-text', 'bitacora.php']
    ];

    $paginaActual = basename($_SERVER['PHP_SELF']);

    foreach ($menu as $item):

        $activo = $paginaActual === $item[2]
            ? 'active'
            : '';

        $disponible = is_file(
            __DIR__ . '/../admin/' . $item[2]
        );

    ?>

        <a href="<?= $disponible
            ? BASE_URL . 'admin/' . $item[2]
            : '#' ?>"

           class="menu-link <?= $activo ?>
           <?= !$disponible ? 'disabled' : '' ?>"

           <?= !$disponible
               ? 'aria-disabled="true" tabindex="-1"'
               : '' ?>>

            <i class="bi <?= $item[1] ?>"></i>

            <span><?= $item[0] ?></span>

        </a>

    <?php endforeach; ?>

    <div class="sidebar-bottom">

        <a href="<?= BASE_URL ?>logout.php"
           class="menu-link logout-link">

            <i class="bi bi-box-arrow-left"></i>
            <span>Cerrar sesión</span>

        </a>

        <small>ONI ESTACIONAMIENTO v1.0</small>

    </div>

</aside>
