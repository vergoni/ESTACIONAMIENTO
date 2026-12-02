<?php
require_once __DIR__ . '/auth.php';
verificarRol('Cliente');
$nombreHeaderCliente = htmlspecialchars((string) ($_SESSION['nombre'] ?? 'Cliente'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<header class="topbar topbar-cliente">
    <div class="topbar-left">
        <button type="button" class="menu-toggle" id="menuToggle" aria-label="Abrir o cerrar menú" aria-controls="sidebar">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <div class="system-status">
            <span class="status-dot" aria-hidden="true"></span>
            <span>Mi estacionamiento</span>
        </div>
    </div>
    <div class="topbar-right">
        <div class="system-clock" aria-label="Hora local">
            <i class="bi bi-clock" aria-hidden="true"></i>
            <span id="reloj"><?= htmlspecialchars(date('H:i:s'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="user-profile">
            <div class="user-avatar"><i class="bi bi-person-fill" aria-hidden="true"></i></div>
            <div>
                <strong><?= $nombreHeaderCliente ?></strong>
                <small>Cliente</small>
            </div>
        </div>
    </div>
</header>
