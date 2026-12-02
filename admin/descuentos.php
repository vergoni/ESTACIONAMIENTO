<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
verificarRol('Administrador');
$_SESSION['csrf_descuentos'] ??= bin2hex(random_bytes(32));
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lock = false;
    try {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf_descuentos'], $token)) throw new RuntimeException('Solicitud no válida.');
        $accion = $_POST['accion'] ?? '';
        if (!in_array($accion, ['crear','editar','estado','eliminar'], true)) throw new RuntimeException('Acción no válida.');
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        if ($accion !== 'crear' && (!$id || $id < 1)) throw new RuntimeException('Identificador no válido.');
        $lock = (int)$pdo->query("SELECT GET_LOCK('oni_park_descuentos', 5)")->fetchColumn() === 1;
        if (!$lock) throw new RuntimeException('Intenta nuevamente.');
        $pdo->beginTransaction();
        $actual = null;
        if ($accion !== 'crear') {
            $q = $pdo->prepare('SELECT * FROM descuentos WHERE id_descuento = ? FOR UPDATE');
            $q->execute([$id]); $actual = $q->fetch();
            if (!$actual) throw new RuntimeException('El descuento no existe.');
        }
        if (in_array($accion,['editar','eliminar'],true)) {
            $q = $pdo->prepare('SELECT COUNT(*) FROM registros WHERE id_descuento = ?'); $q->execute([$id]);
            if ($q->fetchColumn()) throw new RuntimeException('Este descuento tiene historial. Puedes desactivarlo y crear otro.');
        }
        if ($accion === 'eliminar') {
            $q = $pdo->prepare('DELETE FROM descuentos WHERE id_descuento = ?'); $q->execute([$id]);
        } else {
            $d = $accion === 'estado' ? $actual : $_POST;
            $nombre = trim(is_string($d['nombre'] ?? null) ? $d['nombre'] : '');
            $tipo = $d['tipo_cliente'] ?? '';
            $desde = filter_var($d['horas_desde'] ?? '', FILTER_VALIDATE_INT);
            $hasta = ($d['horas_hasta'] ?? '') === '' ? null : filter_var($d['horas_hasta'], FILTER_VALIDATE_INT);
            $pct = filter_var($d['porcentaje'] ?? '', FILTER_VALIDATE_FLOAT);
            $estado = $accion === 'estado' ? ($actual['estado'] === 'Activo' ? 'Inactivo' : 'Activo') : ($d['estado'] ?? '');
            if ($nombre === '' || mb_strlen($nombre)>100 || !in_array($tipo,['Anonimo','Pensionado'],true) || !$desde || $desde<1 || ($hasta !== null && ($hasta === false || $hasta<$desde)) || $pct===false || $pct<0 || $pct>100 || !in_array($estado,['Activo','Inactivo'],true)) throw new RuntimeException('Revisa los datos y el rango de horas.');
            if ($estado === 'Activo') {
                $q=$pdo->prepare("SELECT COUNT(*) FROM descuentos WHERE tipo_cliente=? AND estado='Activo' AND id_descuento<>? AND horas_desde<=? AND (horas_hasta IS NULL OR horas_hasta>=?)");
                $q->execute([$tipo,$accion==='crear'?0:$id,$hasta??2147483647,$desde]);
                if ($q->fetchColumn()) throw new RuntimeException('El rango coincide con otro descuento activo del mismo tipo de cliente.');
            }
            if ($accion==='crear') { $q=$pdo->prepare('INSERT INTO descuentos(nombre,tipo_cliente,horas_desde,horas_hasta,porcentaje,estado) VALUES (?,?,?,?,?,?)'); $q->execute([$nombre,$tipo,$desde,$hasta,$pct,$estado]); }
            elseif ($accion==='editar') { $q=$pdo->prepare('UPDATE descuentos SET nombre=?,tipo_cliente=?,horas_desde=?,horas_hasta=?,porcentaje=?,estado=? WHERE id_descuento=?'); $q->execute([$nombre,$tipo,$desde,$hasta,$pct,$estado,$id]); }
            else { $q=$pdo->prepare('UPDATE descuentos SET estado=? WHERE id_descuento=?'); $q->execute([$estado,$id]); }
        }
        $pdo->commit();
        $pdo->query("SELECT RELEASE_LOCK('oni_park_descuentos')"); $lock=false;
        header('Location: descuentos.php?ok=1'); exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e instanceof PDOException ? 'No se pudo guardar el cambio en la base de datos.' : ($e instanceof RuntimeException ? $e->getMessage() : 'Error al procesar la solicitud.');
    } finally { if ($lock) $pdo->query("SELECT RELEASE_LOCK('oni_park_descuentos')"); }
}
$descuentos=$pdo->query('SELECT * FROM descuentos ORDER BY tipo_cliente, horas_desde, id_descuento')->fetchAll();
$activos=count(array_filter($descuentos,fn($d)=>$d['estado']==='Activo'));
$pensionados=count(array_filter($descuentos,fn($d)=>$d['tipo_cliente']==='Pensionado'));
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ONI ESTACIONAMIENTO | Descuentos</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/css/dashboard.css"><link rel="stylesheet" href="../assets/css/descuentos.css">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body>
<?php require __DIR__.'/../includes/sidebar.php'; ?><main class="main-content"><?php require __DIR__.'/../includes/header.php'; ?><div class="dashboard-content">
<?php if ($error): ?><div class="alert alert-danger"><?=h($error)?></div><?php elseif(isset($_GET['ok'])): ?><div class="alert alert-success">Cambio guardado correctamente.</div><?php endif; ?>
<div class="welcome-section"><div class="section-tag"><i class="bi bi-percent"></i> CONTROL DE DESCUENTOS</div><h1>Gestión de descuentos</h1><p>Configura beneficios por horas y tipo de cliente.</p></div>
<div class="row g-3 mb-4"><?php foreach ([['Total',count($descuentos),'blue','percent'],['Activos',$activos,'green','check-circle'],['Inactivos',count($descuentos)-$activos,'yellow','pause-circle'],['Pensionados',$pensionados,'purple','people']] as [$label,$n,$color,$icon]): ?><div class="col-6 col-md-3"><div class="stat-card <?=h($color)?>"><i class="bi bi-<?=h($icon)?> stat-icon"></i><span><?=h($label)?></span><h2><?=$n?></h2></div></div><?php endforeach; ?></div>
<section class="panel"><div class="panel-heading"><h5>Descuentos registrados</h5><button class="btn btn-primary btn-nuevo" data-bs-toggle="modal" data-bs-target="#modalDescuento" data-accion="crear">+ Nuevo descuento</button></div>
<div class="row g-2 mb-3 filtros-descuentos"><div class="col-md-6"><input class="form-control" id="buscarDescuento" placeholder="Buscar descuento..." aria-label="Buscar descuento"></div><div class="col-md-3"><select class="form-select" id="filtroTipo" aria-label="Tipo de cliente"><option value="">Todos los clientes</option><option value="Anonimo">Anónimo</option><option>Pensionado</option></select></div><div class="col-md-3"><select class="form-select" id="filtroEstado" aria-label="Estado"><option value="">Todos los estados</option><option>Activo</option><option>Inactivo</option></select></div></div>
<div class="table-responsive"><table class="table table-dark table-hover tabla-descuentos"><thead><tr><th>Nombre</th><th>Cliente</th><th>Horas</th><th>Descuento</th><th>Estado</th><th>Acciones</th></tr></thead><tbody id="listaDescuentos">
<?php foreach($descuentos as $d): ?><tr data-nombre="<?=h($d['nombre'])?>" data-tipo="<?=h($d['tipo_cliente'])?>" data-estado="<?=h($d['estado'])?>"><td><?=h($d['nombre'])?></td><td><?=h($d['tipo_cliente'])?></td><td><?=h($d['horas_desde'])?><?= $d['horas_hasta']===null?' o más':' – '.h($d['horas_hasta'])?></td><td><?=h($d['porcentaje'])?>%</td><td><span class="badge <?=$d['estado']==='Activo'?'text-bg-success':'text-bg-secondary'?>"><?=h($d['estado'])?></span></td><td><div class="d-flex gap-2">
<button class="btn btn-sm btn-outline-info" title="Editar" data-bs-toggle="modal" data-bs-target="#modalDescuento" data-accion="editar" data-id="<?=h($d['id_descuento'])?>" data-nombre="<?=h($d['nombre'])?>" data-tipo="<?=h($d['tipo_cliente'])?>" data-desde="<?=h($d['horas_desde'])?>" data-hasta="<?=h($d['horas_hasta'])?>" data-porcentaje="<?=h($d['porcentaje'])?>" data-estado="<?=h($d['estado'])?>"><i class="bi bi-pencil"></i></button>
<?php foreach(['estado'=>['warning','arrow-repeat','Cambiar estado'],'eliminar'=>['danger','trash','Eliminar']] as $a=>[$c,$i,$t]): ?><button class="btn btn-sm btn-outline-<?=$c?>" title="<?=$t?>" data-bs-toggle="modal" data-bs-target="#modalConfirmarDescuento" data-accion="<?=$a?>" data-id="<?=h($d['id_descuento'])?>" data-nombre="<?=h($d['nombre'])?>" data-estado="<?=h($d['estado'])?>"><i class="bi bi-<?=$i?>"></i></button><?php endforeach; ?></div></td></tr><?php endforeach; ?>
<tr id="sinDescuentos" hidden><td colspan="6" class="text-center">No hay resultados.</td></tr></tbody></table></div></section><footer class="dashboard-footer">ONI ESTACIONAMIENTO © 2026 | Gestión de descuentos</footer></div></main>
<div class="modal fade" id="modalDescuento" tabindex="-1" aria-labelledby="tituloDescuento" aria-hidden="true" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><form method="post"><div class="modal-header"><h5 class="modal-title" id="tituloDescuento">Nuevo descuento</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body">
<input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_descuentos'])?>"><input type="hidden" name="accion" id="accionDescuento" value="crear"><input type="hidden" name="id" id="idDescuento">
<label class="form-label" for="nombreDescuento">Nombre</label><input class="form-control mb-3" name="nombre" id="nombreDescuento" maxlength="100" required>
<label class="form-label" for="tipoDescuento">Tipo de cliente</label><select class="form-select mb-3" name="tipo_cliente" id="tipoDescuento"><option value="Anonimo">Anónimo</option><option>Pensionado</option></select>
<div class="row"><div class="col"><label class="form-label" for="desdeDescuento">Desde (horas)</label><input class="form-control" type="number" min="1" max="2147483647" name="horas_desde" id="desdeDescuento" required value="1"></div><div class="col"><label class="form-label" for="hastaDescuento">Hasta (horas)</label><input class="form-control" type="number" min="1" max="2147483647" name="horas_hasta" id="hastaDescuento" placeholder="Sin límite"></div></div><small class="text-secondary">Deja Hasta vacío para un rango sin límite.</small>
<label class="form-label mt-3" for="porcentajeDescuento">Porcentaje (%)</label><input class="form-control mb-3" type="number" min="0" max="100" step="0.01" name="porcentaje" id="porcentajeDescuento" required>
<label class="form-label" for="estadoDescuento">Estado</label><select class="form-select" name="estado" id="estadoDescuento"><option>Activo</option><option>Inactivo</option></select></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary" type="submit">Guardar descuento</button></div></form></div></div></div>
<div class="modal fade" id="modalConfirmarDescuento" tabindex="-1" aria-labelledby="tituloConfirmarDescuento" aria-hidden="true" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><form method="post"><div class="modal-header"><h5 class="modal-title" id="tituloConfirmarDescuento">Confirmar</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_descuentos'])?>"><input type="hidden" name="accion" id="accionConfirmarDescuento"><input type="hidden" name="id" id="idConfirmarDescuento"><p id="mensajeConfirmarDescuento"></p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-danger" id="botonConfirmarDescuento" disabled>Confirmar</button></div></form></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="../assets/js/dashboard.js"></script><script src="../assets/js/descuentos.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
