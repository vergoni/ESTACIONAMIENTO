
<?php

session_start();

require_once __DIR__ . '/config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usuario = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    $sql = "SELECT u.*, r.nombre AS rol
            FROM usuarios u
            INNER JOIN roles r
                ON u.id_rol = r.id_rol
            WHERE u.usuario = ?
            AND u.estado = 'Activo'";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario]);

    $datos = $stmt->fetch();

    if ($datos && password_verify(
        $contrasena,
        $datos['contrasena']
    )) {

        session_regenerate_id(true);

        $_SESSION['id_usuario'] = $datos['id_usuario'];
        $_SESSION['nombre'] = $datos['nombre'];
        $_SESSION['rol'] = $datos['rol'];

        switch ($datos['rol']) {

            case 'Administrador':
                header('Location: admin/index.php');
                exit;

            case 'Operador':
                header('Location: operador/index.php');
                exit;

            case 'Cliente':
                header('Location: cliente/index.php');
                exit;

            default:
                $_SESSION = [];
                session_destroy();
                $error = 'Rol no autorizado.';
        }

    } else {

        $error = 'Usuario o contraseña incorrectos.';

    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>ONI ESTACIONAMIENTO | Iniciar sesión</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="assets/css/style.css">


<link rel="stylesheet" href="assets/css/oni-noir.css?v=31">
</head>

<body class="login-body">

    <div class="login-container">

        <div class="brand">

            <h2>ONI <span>ESTACIONAMIENTO</span></h2>

            <p>Sistema inteligente de estacionamiento</p>

        </div>

        <div class="login-card">

            <h2>Bienvenido</h2>

            <p class="subtitle">
                Ingresa tus credenciales para continuar.
            </p>

            <?php if ($error): ?>

                <div class="alert alert-danger">

                    <?= htmlspecialchars($error) ?>

                </div>

            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">

                    <label class="form-label">
                        Usuario
                    </label>

                    <input type="text"
                           name="usuario"
                           class="form-control"
                           placeholder="Ingresa tu usuario"
                           autocomplete="username"
                           required>

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        Contraseña
                    </label>

                    <input type="password"
                           name="contrasena"
                           class="form-control"
                           placeholder="Ingresa tu contraseña"
                           autocomplete="current-password"
                           required>

                </div>

                <button type="submit"
                        class="btn btn-login w-100">

                    Iniciar sesión

                </button>

            </form>

        </div>

        <footer>

            ONI ESTACIONAMIENTO © 2026 | Versión 1.0

        </footer>

    </div>

<script src="assets/js/oni-dust.js?v=31" defer></script></body>

</html>
