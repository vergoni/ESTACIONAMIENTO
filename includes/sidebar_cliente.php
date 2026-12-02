<?php
require_once __DIR__ . '/auth.php';
verificarRol('Cliente');
$menuCliente = [
    ['Inicio', 'bi-grid-1x2-fill', 'index.php'],
    ['Mi credencial', 'bi-qr-code', 'credencial.php'],
    ['Mis vehículos', 'bi-car-front', 'vehiculos.php'],
    ['Estacionarme', 'bi-p-square', 'estacionamiento.php'],
    ['Mis pagos', 'bi-wallet2', 'pagos.php'],
    ['Mis tickets', 'bi-receipt', 'tickets.php'],
    ['Mi historial', 'bi-clock-history', 'historial.php'],
];
$paginaCliente = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$baseCliente = rtrim(BASE_URL, '/') . '/';
$escMenuCliente = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<aside class="sidebar sidebar-cliente" id="sidebar">
    <div class="sidebar-brand">
        <h2>ONI <span>ESTACIONAMIENTO</span></h2>
        <small>CLIENTE</small>
    </div>
    <div class="menu-title">MI ESTACIONAMIENTO</div>
    <nav aria-label="Men&uacute; del cliente">
        <?php foreach ($menuCliente as [$titulo, $icono, $archivo]):
            $ruta = __DIR__ . '/../cliente/' . $archivo;
            $disponible = is_file($ruta) && filesize($ruta) > 0;
            $activo = $paginaCliente === $archivo;
        ?>
        <a class="menu-link<?= $activo ? ' active' : '' ?><?= !$disponible ? ' disabled' : '' ?>"
           href="<?= $disponible ? $escMenuCliente($baseCliente . 'cliente/' . $archivo) : '#' ?>"
           <?= $activo ? 'aria-current="page"' : '' ?>
           <?= !$disponible ? 'aria-disabled="true" tabindex="-1"' : '' ?>>
            <i class="bi <?= $escMenuCliente($icono) ?>" aria-hidden="true"></i>
            <span><?= $escMenuCliente($titulo) ?></span>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <a class="menu-link logout-link" href="<?= $escMenuCliente($baseCliente . 'logout.php') ?>">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            <span>Cerrar sesi&oacute;n</span>
        </a>
        <small>ONI ESTACIONAMIENTO v1.0</small>
    </div>
</aside>
