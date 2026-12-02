<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

verificarRol('Administrador');

// Token de seguridad del formulario
if (empty($_SESSION['csrf_espacios'])) {
    $_SESSION['csrf_espacios'] = bin2hex(random_bytes(32));
}

$error = '';

// Guardar nuevo espacio
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['accion'] ?? '') === 'crear') {

    $numero = strtoupper(trim(is_string($_POST['numero'] ?? null) ? $_POST['numero'] : ''));
    $estado = $_POST['estado'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_espacios'], $token)) {

        $error = 'Solicitud no valida.';

    } elseif (!preg_match('/^[A-Z0-9-]{1,10}$/D', $numero)) {

        $error = 'Introduce un numero de espacio valido.';

    } elseif (!in_array($estado, ['Disponible', 'Mantenimiento'], true)) {

        $error = 'Estado no valido.';

    } else {

        try {

            $consulta = $pdo->prepare(
                "INSERT INTO espacios (numero, estado)
                 VALUES (?, ?)"
            );

            $consulta->execute([$numero, $estado]);

            header('Location: espacios.php?creado=1');
            exit;

        } catch (PDOException $e) {

            if (($e->errorInfo[1] ?? 0) == 1062) {
                $error = 'Este espacio ya existe.';
            } else {
                $error = 'No se pudo guardar el espacio.';
            }
        }
    }
}

// Editar espacio existente
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['accion'] ?? '') === 'editar') {
    $id = filter_var($_POST['id_espacio'] ?? '', FILTER_VALIDATE_INT);
    $numero = strtoupper(trim(is_string($_POST['numero'] ?? null) ? $_POST['numero'] : ''));
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_espacios'], $token)) {
        $error = 'Solicitud no valida.';
    } elseif (!$id || $id < 1) {
        $error = 'Identificador no valido.';
    } elseif (!preg_match('/^[A-Z0-9-]{1,10}$/D', $numero)) {
        $error = 'Introduce un numero de espacio valido.';
    } else {
        try {
            $consulta = $pdo->prepare(
                "UPDATE espacios SET numero = ?
                 WHERE id_espacio = ? AND estado != 'Ocupado'"
            );
            $consulta->execute([$numero, $id]);
            if ($consulta->rowCount() > 0) {
                header('Location: espacios.php?editado=1');
                exit;
            }
            $error = 'No hubo cambios o el espacio no se puede editar.';
        } catch (PDOException $e) {
            $error = (($e->errorInfo[1] ?? 0) == 1062)
                ? 'Este numero de espacio ya existe.'
                : 'No se pudo actualizar el espacio.';
        }
    }
}

// Cambiar estado del espacio
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['accion'] ?? '') === 'cambiar_estado') {

    $id = filter_var(
        $_POST['id_espacio'] ?? '',
        FILTER_VALIDATE_INT
    );

    $nuevoEstado = $_POST['nuevo_estado'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_espacios'], $token)) {

        $error = 'Solicitud no valida.';

    } elseif (!$id || $id < 1) {

        $error = 'Identificador no valido.';

    } elseif (!in_array(
        $nuevoEstado,
        ['Disponible', 'Mantenimiento'],
        true
    )) {

        $error = 'Estado no valido.';

    } else {

        try {

            $consulta = $pdo->prepare(
                "UPDATE espacios
                 SET estado = ?
                 WHERE id_espacio = ?
                 AND estado IN ('Disponible', 'Mantenimiento')
                 AND estado != ?"
            );

            $consulta->execute([
                $nuevoEstado,
                $id,
                $nuevoEstado
            ]);

            if ($consulta->rowCount() > 0) {

                header('Location: espacios.php?estado_actualizado=1');
                exit;

            } else {

                $error = 'No se pudo cambiar el estado del espacio.';

            }

        } catch (PDOException $e) {

            $error = 'Error al actualizar el estado.';

        }
    }
}


// Eliminar espacio
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['accion'] ?? '') === 'eliminar') {
    $id = filter_var($_POST['id_espacio'] ?? '', FILTER_VALIDATE_INT);
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_espacios'], $token)) {
        $error = 'Solicitud no valida.';
    } elseif (!$id || $id < 1) {
        $error = 'Identificador no valido.';
    } else {
        try {
            $consulta = $pdo->prepare(
                "DELETE FROM espacios
                 WHERE id_espacio = ?
                 AND estado != 'Ocupado'
                 AND NOT EXISTS (SELECT 1 FROM registros
                     WHERE registros.id_espacio = espacios.id_espacio)
                 AND NOT EXISTS (SELECT 1 FROM tarifas
                     WHERE tarifas.id_espacio = espacios.id_espacio)"
            );
            $consulta->execute([$id]);
            if ($consulta->rowCount() > 0) {
                header('Location: espacios.php?eliminado=1');
                exit;
            }
            $error = 'No se puede eliminar el espacio porque esta ocupado, tiene historial, tiene tarifas o no existe.';
        } catch (PDOException $e) {
            $error = 'No se pudo eliminar el espacio.';
        }
    }
}

$espacios = $pdo->query(
    "SELECT * FROM espacios ORDER BY numero ASC"
)->fetchAll();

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

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>ONI ESTACIONAMIENTO | Espacios</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

    <link rel="stylesheet"
          href="../assets/css/espacios.css?v=2">


<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head>

<body>

    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">

        <?php require __DIR__ . '/../includes/header.php'; ?>

        <div class="dashboard-content">

            <?php if (isset($_GET['eliminado'])): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill"></i>
                    Espacio eliminado correctamente.
                </div>
            <?php endif; ?>


            <?php if (isset($_GET['estado_actualizado'])): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill"></i>
                    Estado del espacio actualizado correctamente.
                </div>
            <?php endif; ?>


            <?php if (isset($_GET['editado'])): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill"></i>
                    Espacio actualizado correctamente.
                </div>
            <?php endif; ?>

<?php if (isset($_GET['creado'])): ?>

    <div class="alert alert-success">
        <i class="bi bi-check-circle-fill"></i>
        Espacio registrado correctamente.
    </div>

<?php endif; ?>

<?php if ($error !== ''): ?>

    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>


            <div class="welcome-section">

                <div class="section-tag">
                    <i class="bi bi-p-square"></i>
                    CONTROL DE ESTACIONAMIENTO
                </div>

                <h1>Gestión de espacios</h1>

                <p>
                    Administra los lugares del estacionamiento.
                </p>

            </div>

            <!-- ESTADISTICAS -->

            <div class="row g-3 mb-4">

                <div class="col-md-3">
                    <div class="stat-card blue">
                        <i class="bi bi-grid stat-icon"></i>
                        <span>Total de espacios</span>
                        <h2><?= count($espacios) ?></h2>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="stat-card green">
                        <i class="bi bi-p-square stat-icon"></i>
                        <span>Disponibles</span>
                        <h2><?= $disponibles ?></h2>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="stat-card blue">
                        <i class="bi bi-car-front stat-icon"></i>
                        <span>Ocupados</span>
                        <h2><?= $ocupados ?></h2>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="stat-card yellow">
                        <i class="bi bi-tools stat-icon"></i>
                        <span>Mantenimiento</span>
                        <h2><?= $mantenimiento ?></h2>
                    </div>
                </div>

            </div>

            <!-- ESPACIOS -->

            <section class="panel">

                <div class="panel-heading">

                    <h5>
                        <i class="bi bi-grid-3x3-gap"></i>
                        Espacios registrados
                    </h5>

                    <button type="button" class="btn btn-nuevo"
        data-bs-toggle="modal"
        data-bs-target="#modalNuevoEspacio">
                        <i class="bi bi-plus-lg"></i>
                        Nuevo espacio
                    </button>

                </div>

                <div class="espacios-grid">

                    <?php foreach ($espacios as $espacio): ?>

                        <article class="espacio-card <?= strtolower($espacio['estado']) ?>">

                            <div class="espacio-header">

                                <span>ESTACIONAMIENTO</span>

                                <i class="bi bi-circle-fill"></i>

                            </div>

                            <h2>
                                <?= htmlspecialchars($espacio['numero']) ?>
                            </h2>

                            <div class="espacio-icono">

                                <?php if ($espacio['estado'] === 'Ocupado'): ?>

                                    <i class="bi bi-car-front-fill"></i>

                                <?php elseif ($espacio['estado'] === 'Mantenimiento'): ?>

                                    <i class="bi bi-tools"></i>

                                <?php else: ?>

                                    <i class="bi bi-p-square"></i>

                                <?php endif; ?>

                            </div>

                            <span class="espacio-estado">

                                <?= htmlspecialchars($espacio['estado']) ?>

                            </span>

                            <div class="espacio-acciones">

                                <button type="button"
        class="accion editar"
        title="Editar espacio"
        data-id="<?= (int) $espacio['id_espacio'] ?>"
        data-numero="<?= htmlspecialchars($espacio['numero'], ENT_QUOTES, 'UTF-8') ?>"
        <?= $espacio['estado'] === 'Ocupado' ? 'disabled' : '' ?>>

    <i class="bi bi-pencil-square"></i>

</button>

                                
<button type="button"
        class="accion mantenimiento"
        title="Cambiar estado"
        data-id="<?= (int) $espacio['id_espacio'] ?>"
        data-numero="<?= htmlspecialchars($espacio['numero'], ENT_QUOTES, 'UTF-8') ?>"
        data-estado="<?= htmlspecialchars($espacio['estado'], ENT_QUOTES, 'UTF-8') ?>"
        <?= $espacio['estado'] === 'Ocupado' ? 'disabled' : '' ?>>

    <i class="bi bi-tools"></i>

</button>


                                
<button type="button"
        class="accion eliminar"
        title="Eliminar espacio"
        data-id="<?= (int) $espacio['id_espacio'] ?>"
        data-numero="<?= htmlspecialchars($espacio['numero'], ENT_QUOTES, 'UTF-8') ?>"
        <?= $espacio['estado'] === 'Ocupado' ? 'disabled' : '' ?>>

    <i class="bi bi-trash"></i>

</button>


                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            </section>

            <footer class="dashboard-footer">
                ONI ESTACIONAMIENTO © 2026 | Gestión de espacios
            </footer>

        </div>

    </main>

<!-- MODAL NUEVO ESPACIO -->

<div class="modal fade"
     id="modalNuevoEspacio"
     tabindex="-1"
     aria-labelledby="tituloNuevoEspacio"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content modal-oni">

            <div class="modal-header">

                <h5 class="modal-title" id="tituloNuevoEspacio">

                    <i class="bi bi-p-square"></i>
                    Nuevo espacio

                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar">
                </button>

            </div>

            <form method="POST">
                <input type="hidden" name="accion" value="crear">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_espacios']) ?>">


                <div class="modal-body">

                    <label for="numero" class="form-label">
                        Número del espacio
                    </label>

                    <input type="text"
                           class="form-control"
                           id="numero"
                           name="numero"
                           placeholder="Ejemplo: A-11"
                           maxlength="10"
                           required>

                    <small class="form-help">
                        Identificador único del estacionamiento.
                    </small>

                    <div class="mt-3">

                        <label for="estado" class="form-label">
                            Estado inicial
                        </label>

                        <select class="form-select"
                                id="estado"
                                name="estado">

                            <option value="Disponible">
                                Disponible
                            </option>

                            <option value="Mantenimiento">
                                Mantenimiento
                            </option>

                        </select>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-cancelar"
                            data-bs-dismiss="modal">

                        Cancelar

                    </button>

                    <button type="submit"
        class="btn btn-nuevo">

                        <i class="bi bi-check-lg"></i>
                        Guardar espacio

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!-- MODAL EDITAR ESPACIO -->

<div class="modal fade"
     id="modalEditarEspacio"
     tabindex="-1"
     aria-labelledby="tituloEditarEspacio"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content modal-oni">

            <div class="modal-header">

                <h5 class="modal-title" id="tituloEditarEspacio">
                    <i class="bi bi-pencil-square"></i>
                    Editar espacio
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar">
                </button>

            </div>

            <form method="POST">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_espacios']) ?>">

                <input type="hidden"
                       name="id_espacio"
                       id="editarId">

                <div class="modal-body">

                    <label for="editarNumero" class="form-label">
                        Número del espacio
                    </label>

                    <input type="text"
                           class="form-control"
                           name="numero"
                           id="editarNumero"
                           maxlength="10"
                           required>

                    <small class="form-help">
                        Modifica el identificador del espacio.
                    </small>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-cancelar"
                            data-bs-dismiss="modal">
                        Cancelar
                    </button>

                    <button type="submit"
                            class="btn btn-nuevo">

                        <i class="bi bi-check-lg"></i>
                        Guardar cambios

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!-- MODAL CAMBIAR ESTADO -->

<div class="modal fade"
     id="modalEstadoEspacio"
     tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content modal-oni">

            <div class="modal-header">

                <h5 class="modal-title">
                    <i class="bi bi-tools"></i>
                    Cambiar estado
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                </button>

            </div>

            <form method="POST">

                <input type="hidden"
                       name="accion"
                       value="cambiar_estado">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_espacios']) ?>">

                <input type="hidden"
                       name="id_espacio"
                       id="estadoId">

                <input type="hidden"
                       name="nuevo_estado"
                       id="nuevoEstado">

                <div class="modal-body">

                    <p id="mensajeEstado"></p>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-cancelar"
                            data-bs-dismiss="modal">
                        Cancelar
                    </button>

                    <button type="submit"
                            class="btn btn-warning">

                        <i class="bi bi-check-lg"></i>
                        Confirmar cambio

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- MODAL ELIMINAR ESPACIO -->

<div class="modal fade"
     id="modalEliminarEspacio"
     tabindex="-1"
     aria-labelledby="tituloEliminarEspacio"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content modal-oni">

            <div class="modal-header">

                <h5 class="modal-title text-danger"
                    id="tituloEliminarEspacio">

                    <i class="bi bi-trash"></i>
                    Eliminar espacio

                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar">
                </button>

            </div>

            <form method="POST">

                <input type="hidden"
                       name="accion"
                       value="eliminar">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_espacios']) ?>">

                <input type="hidden"
                       name="id_espacio"
                       id="eliminarId">

                <div class="modal-body">

                    <div class="text-center mb-3">

                        <i class="bi bi-exclamation-triangle-fill
                                  text-danger display-4"></i>

                    </div>

                    <p id="mensajeEliminar"
                       class="text-center">
                    </p>

                    <div class="alert alert-danger">

                        Esta accion es permanente y no se
                        puede deshacer.

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-cancelar"
                            data-bs-dismiss="modal">

                        Cancelar

                    </button>

                    <button type="submit"
                            class="btn btn-danger">

                        <i class="bi bi-trash"></i>
                        Eliminar espacio

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- JAVASCRIPT DE BOOTSTRAP -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="../assets/js/dashboard.js"></script>
    <script src="../assets/js/espacios.js"></script>

<script src="../assets/js/oni-dust.js?v=31" defer></script></body>

</html>




