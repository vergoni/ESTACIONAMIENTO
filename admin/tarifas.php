<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
verificarRol('Administrador');
if (empty($_SESSION['csrf_tarifas'])) $_SESSION['csrf_tarifas'] = bin2hex(random_bytes(32));
function hTarifa($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf_tarifas'], $token)) throw new RuntimeException('Solicitud no válida.');
        $accion = $_POST['accion'] ?? '';
        if (!in_array($accion, ['crear','editar','estado','eliminar'], true)) throw new RuntimeException('Acción no válida.');
        $id = filter_var($_POST['id_tarifa'] ?? '', FILTER_VALIDATE_INT);
        $pdo->beginTransaction();
        // Serializar cambios de tarifas mediante bloqueo de los espacios.
        $pdo->query('SELECT id_espacio FROM espacios ORDER BY id_espacio FOR UPDATE')->fetchAll();
        $actual = null;
        if ($accion !== 'crear') {
            $q = $pdo->prepare('SELECT * FROM tarifas WHERE id_tarifa = ? FOR UPDATE');
            $q->execute([$id]); $actual = $q->fetch();
            if (!$actual) throw new RuntimeException('Tarifa no encontrada.');
        }
        if ($accion === 'eliminar') {
            $q = $pdo->prepare('DELETE FROM tarifas WHERE id_tarifa = ? AND NOT EXISTS (SELECT 1 FROM registros WHERE registros.id_tarifa = tarifas.id_tarifa)');
            $q->execute([$id]);
            if (!$q->rowCount()) throw new RuntimeException('La tarifa tiene historial. Puedes desactivarla.');
        } else {
            $espacio = $accion === 'estado' ? $actual['id_espacio'] : filter_var($_POST['id_espacio'] ?? '', FILTER_VALIDATE_INT);
            $horas = $accion === 'estado' ? $actual['horas_minimas'] : filter_var($_POST['horas_minimas'] ?? '', FILTER_VALIDATE_INT);
            $precio = $accion === 'estado' ? $actual['precio_hora'] : ($_POST['precio_hora'] ?? '');
            $estado = $accion === 'estado' ? ($actual['estado'] === 'Activa' ? 'Inactiva' : 'Activa') : ($_POST['estado'] ?? '');
            if (!$espacio || !$horas || $horas < 1 || $horas > 2147483647 || !is_string($precio) || !preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $precio) || (float)$precio <= 0 || !in_array($estado,['Activa','Inactiva'],true)) throw new RuntimeException('Revisa el espacio, las horas, el precio y el estado.');
            $q = $pdo->prepare('SELECT id_espacio FROM espacios WHERE id_espacio = ?'); $q->execute([$espacio]);
            if (!$q->fetch()) throw new RuntimeException('El espacio no existe.');
            if ($estado === 'Activa') {
                $q = $pdo->prepare("SELECT id_tarifa FROM tarifas WHERE id_espacio = ? AND estado = 'Activa' AND id_tarifa <> ?");
                $q->execute([$espacio, $actual ? $id : 0]);
                if ($q->fetch()) throw new RuntimeException('Este espacio ya tiene una tarifa activa. Desactívala primero.');
            }
            if ($accion === 'crear') {
                $q = $pdo->prepare('INSERT INTO tarifas (id_espacio, horas_minimas, precio_hora, estado) VALUES (?,?,?,?)'); $q->execute([$espacio,$horas,$precio,$estado]);
            } elseif ($accion === 'estado') {
                $q = $pdo->prepare('UPDATE tarifas SET estado = ? WHERE id_tarifa = ?'); $q->execute([$estado,$id]);
            } else {
                $q = $pdo->prepare('SELECT 1 FROM registros WHERE id_tarifa = ? LIMIT 1'); $q->execute([$id]);
                if ($q->fetch()) throw new RuntimeException('Esta tarifa tiene historial. Desactívala y crea una nueva.');
                $q = $pdo->prepare('UPDATE tarifas SET id_espacio=?, horas_minimas=?, precio_hora=?, estado=? WHERE id_tarifa=?'); $q->execute([$espacio,$horas,$precio,$estado,$id]);
            }
        }
        $pdo->commit(); $_SESSION['tarifa_exito'] = 'Operación realizada correctamente.'; header('Location: tarifas.php'); exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e instanceof PDOException ? 'No se pudo guardar el cambio en la base de datos.' : ($e instanceof RuntimeException ? $e->getMessage() : 'No se pudo realizar la operación.');
    }
}
$exito = $_SESSION['tarifa_exito'] ?? ''; unset($_SESSION['tarifa_exito']);
$espacios = $pdo->query('SELECT id_espacio, numero FROM espacios ORDER BY numero')->fetchAll();
$tarifas = $pdo->query('SELECT t.*, e.numero, EXISTS(SELECT 1 FROM registros r WHERE r.id_tarifa=t.id_tarifa) AS historial FROM tarifas t JOIN espacios e ON e.id_espacio=t.id_espacio ORDER BY e.numero,t.id_tarifa DESC')->fetchAll();
$activas = array_filter($tarifas, fn($t) => $t['estado']==='Activa');
$promedio = count($activas) ? array_sum(array_column($activas,'precio_hora'))/count($activas) : 0;
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ONI ESTACIONAMIENTO | Tarifas</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/css/dashboard.css"><link rel="stylesheet" href="../assets/css/tarifas.css">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body>
<?php require __DIR__.'/../includes/sidebar.php'; ?><main class="main-content"><?php require __DIR__.'/../includes/header.php'; ?><div class="dashboard-content">
<?php if ($error): ?><div class="alert alert-danger"><?= hTarifa($error) ?></div><?php endif; ?>
<?php if ($exito): ?><div class="alert alert-success"><?= hTarifa($exito) ?></div><?php endif; ?>
<div class="welcome-section"><div class="section-tag"><i class="bi bi-cash-stack"></i> CONTROL DE TARIFAS</div><h1>Gestión de tarifas</h1><p>Configura los precios y las horas mínimas del estacionamiento.</p></div>
<div class="row g-3 mb-4"><?php foreach ([['Total de tarifas',count($tarifas),'blue','cash-stack'],['Activas',count($activas),'green','check-circle'],['Inactivas',count($tarifas)-count($activas),'yellow','pause-circle'],['Precio promedio activo','$'.number_format($promedio,2),'purple','currency-dollar']] as $s): ?><div class="col-md-3"><div class="stat-card <?= $s[2] ?>"><i class="bi bi-<?= $s[3] ?> stat-icon"></i><span><?= $s[0] ?></span><h2><?= $s[1] ?></h2></div></div><?php endforeach; ?></div>
<section class="panel"><div class="panel-heading d-flex flex-wrap gap-2 justify-content-between"><h5>Tarifas registradas</h5><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTarifa" data-accion="crear"><i class="bi bi-plus-lg"></i> Nueva tarifa</button></div>
<div class="d-flex flex-wrap gap-2 mb-3" data-bs-theme="dark"><input class="form-control w-auto" id="buscarTarifa" placeholder="Buscar espacio"><select class="form-select w-auto" id="filtroTarifa"><option value="">Todos los estados</option><option>Activa</option><option>Inactiva</option></select></div>
<div class="table-responsive"><table class="table table-dark table-hover align-middle"><thead><tr><th>Espacio</th><th>Horas mínimas</th><th>Precio/hora MXN</th><th>Estado</th><th>Acciones</th></tr></thead><tbody id="listaTarifas">
<?php foreach ($tarifas as $t): ?><tr data-numero="<?= hTarifa($t['numero']) ?>" data-estado="<?= hTarifa($t['estado']) ?>"><td><?= hTarifa($t['numero']) ?></td><td><?= hTarifa($t['horas_minimas']) ?></td><td>$<?= number_format($t['precio_hora'],2) ?></td><td><span class="badge text-bg-<?= $t['estado']==='Activa'?'success':'secondary' ?>"><?= hTarifa($t['estado']) ?></span></td><td><div class="d-flex gap-2 flex-wrap">
<button class="btn btn-sm btn-outline-info" title="Editar" data-bs-toggle="modal" data-bs-target="#modalTarifa" data-accion="editar" data-id="<?= (int)$t['id_tarifa'] ?>" data-espacio="<?= (int)$t['id_espacio'] ?>" data-horas="<?= (int)$t['horas_minimas'] ?>" data-precio="<?= hTarifa($t['precio_hora']) ?>" data-estado="<?= hTarifa($t['estado']) ?>" <?= $t['historial']?'disabled':'' ?>><i class="bi bi-pencil-square"></i></button>
<?php foreach (['estado'=>['warning','arrow-repeat','Cambiar estado'],'eliminar'=>['danger','trash','Eliminar']] as $a=>$b): ?><button class="btn btn-sm btn-outline-<?= $b[0] ?>" title="<?= $b[2] ?>" data-bs-toggle="modal" data-bs-target="#modalConfirmarTarifa" data-accion="<?= $a ?>" data-id="<?= (int)$t['id_tarifa'] ?>" data-numero="<?= hTarifa($t['numero']) ?>" data-estado="<?= hTarifa($t['estado']) ?>" <?= $a==='eliminar' && $t['historial']?'disabled':'' ?>><i class="bi bi-<?= $b[1] ?>"></i></button><?php endforeach; ?></div></td></tr><?php endforeach; ?>
</tbody></table><p id="sinTarifas" <?= $tarifas?'hidden':'' ?>>No hay tarifas que mostrar.</p></div></section><footer class="dashboard-footer">ONI ESTACIONAMIENTO | Gestión de tarifas</footer></div></main>
<div class="modal fade" id="modalTarifa" tabindex="-1" aria-labelledby="tituloTarifa" aria-hidden="true" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST"><div class="modal-header"><h5 class="modal-title" id="tituloTarifa">Nueva tarifa</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><input type="hidden" name="csrf_token" value="<?= hTarifa($_SESSION['csrf_tarifas']) ?>"><input type="hidden" name="accion" id="accionTarifa" value="crear"><input type="hidden" name="id_tarifa" id="idTarifa"><label class="form-label" for="espacioTarifa">Espacio</label><select class="form-select mb-3" name="id_espacio" id="espacioTarifa" required><option value="">Selecciona un espacio</option><?php foreach ($espacios as $e): ?><option value="<?= (int)$e['id_espacio'] ?>"><?= hTarifa($e['numero']) ?></option><?php endforeach; ?></select><label class="form-label" for="horasTarifa">Horas mínimas</label><input class="form-control mb-3" type="number" min="1" max="2147483647" name="horas_minimas" id="horasTarifa" value="1" required><label class="form-label" for="precioTarifa">Precio por hora (MXN)</label><input class="form-control mb-3" type="number" min="0.01" max="99999999.99" step="0.01" name="precio_hora" id="precioTarifa" required><label class="form-label" for="estadoTarifa">Estado</label><select class="form-select" name="estado" id="estadoTarifa"><option>Activa</option><option>Inactiva</option></select></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary" type="submit">Guardar tarifa</button></div></form></div></div></div>
<div class="modal fade" id="modalConfirmarTarifa" tabindex="-1" aria-labelledby="tituloConfirmarTarifa" aria-hidden="true" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST"><div class="modal-header"><h5 class="modal-title" id="tituloConfirmarTarifa">Confirmar operación</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><input type="hidden" name="csrf_token" value="<?= hTarifa($_SESSION['csrf_tarifas']) ?>"><input type="hidden" name="accion" id="accionConfirmarTarifa"><input type="hidden" name="id_tarifa" id="idConfirmarTarifa"><p id="mensajeConfirmarTarifa"></p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-danger" id="botonConfirmarTarifa">Confirmar</button></div></form></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="../assets/js/dashboard.js"></script><script src="../assets/js/tarifas.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
