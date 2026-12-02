<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';

function verificarRol($rol)
{
    if (
        !isset($_SESSION['id_usuario']) ||
        ($_SESSION['rol'] ?? '') !== $rol
    ) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}