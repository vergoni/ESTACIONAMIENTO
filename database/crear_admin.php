<?php

require_once __DIR__ . '/../config/database.php';

$nombre = 'Administrador General';
$usuario = 'admin';
$contrasena = password_hash('admin123', PASSWORD_DEFAULT);

$consulta = $pdo->prepare(
    "SELECT id_rol FROM roles WHERE nombre = ?"
);

$consulta->execute(['Administrador']);
$rol = $consulta->fetch();

if (!$rol) {
    exit('No existe el rol Administrador.');
}

$consulta = $pdo->prepare(
    "SELECT id_usuario FROM usuarios WHERE usuario = ?"
);

$consulta->execute([$usuario]);

if ($consulta->fetch()) {
    exit('El administrador ya existe.');
}

$sql = "INSERT INTO usuarios
        (id_rol, nombre, usuario, contrasena, estado)
        VALUES (?, ?, ?, ?, 'Activo')";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $rol['id_rol'],
    $nombre,
    $usuario,
    $contrasena
]);

echo 'Administrador creado correctamente.';