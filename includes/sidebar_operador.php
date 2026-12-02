<?php
require_once __DIR__ . '/auth.php';
verificarRol('Operador');
$menuOperador = [
    ['Dashboard', 'bi-grid-1x2-fill', 'index.php'],
    ['Mi asistencia', 'bi-person-check', 'asistencia.php'],
    ['Registros', 'bi-car-front', 'registros.php'],
    ['Tickets', 'bi-qr-code', 'tickets.php'],
    ['Mis reportes', 'bi-bar-chart', 'reportes.php'],
];
$paginaOperador = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$baseOperador = rtrim(BASE_URL, '/') . '/';
$escMenu = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<aside class="sidebar sidebar-operador" id="sidebar">
    <div class="sidebar-brand">
        <h2>ONI <span>ESTACIONAMIENTO</span></h2>
        <small>OPERADOR</small>
    </div>
    <div class="menu-title">MI ESTACI&Oacute;N DE TRABAJO</div>
    <nav aria-label="Men&uacute; del operador">
        <?php foreach ($menuOperador as [$titulo, $icono, $archivo]):
            $ruta = __DIR__ . '/../operador/' . $archivo;
            $disponible = is_file($ruta) && filesize($ruta) > 0;
            $activo = $paginaOperador === $archivo;
        ?>
        <a class="menu-link<?= $activo ? ' active' : '' ?><?= !$disponible ? ' disabled' : '' ?>"
           href="<?= $disponible ? $escMenu($baseOperador . 'operador/' . $archivo) : '#' ?>"
           <?= $activo ? 'aria-current="page"' : '' ?>
           <?= !$disponible ? 'aria-disabled="true" tabindex="-1"' : '' ?>>
            <i class="bi <?= $escMenu($icono) ?>" aria-hidden="true"></i>
            <span><?= $escMenu($titulo) ?></span>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <a class="menu-link logout-link" href="<?= $escMenu($baseOperador . 'logout.php') ?>">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            <span>Cerrar sesi&oacute;n</span>
        </a>
        <small>ONI ESTACIONAMIENTO v1.0</small>
    </div>
</aside>
