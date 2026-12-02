<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
verificarRol('Cliente');
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../modules/cliente_service.php';
header('Cache-Control: no-store');
$h = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$money = static fn($v): string => '$'.number_format((float)$v,2);
$error = ''; $c=[]; $vehiculos=[]; $registros=[]; $pagos=[];
try {
    $c=cliIdentidad($pdo);
    $vehiculos=cliVehiculos($pdo);
    $registros=cliRegistros($pdo);
    $pagos=cliPagos($pdo);
} catch (Throwable $e) {
    error_log('ONI ESTACIONAMIENTO cliente dashboard: '.$e->getMessage());
    $error='No fue posible cargar tu cuenta. Comprueba con el administrador que esté vinculada a un cliente activo.';
}
$activos=array_values(array_filter($registros,static fn($r)=>$r['estado_registro']==='Activo'));
$totalPagado=array_sum(array_map(static fn($p)=>$p['estado']==='Pagado'?(float)$p['monto']:0,$pagos));
$base=rtrim(BASE_URL,'/').'/';
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mi estacionamiento | ONI ESTACIONAMIENTO</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= $h($base) ?>assets/css/dashboard.css" rel="stylesheet">
<link href="<?= $h($base) ?>assets/css/cliente.css" rel="stylesheet">

<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body class="cliente-body">
<?php require __DIR__.'/../includes/sidebar_cliente.php'; ?>
<main class="main-content">
<?php require __DIR__.'/../includes/header_cliente.php'; ?>
<div class="dashboard-content cliente-content">
<section class="welcome-section mb-4"><span class="section-tag">MI ESTACIONAMIENTO</span><h1>Bienvenido, <?= $h($_SESSION['nombre']??'Cliente') ?></h1><p>Consulta tus vehículos y administra tus estacionamientos.</p></section>
<?php if($error): ?><div class="alert alert-warning" role="alert"><?= $h($error) ?></div><?php else: ?>
<div class="row g-3 mb-4">
<?php foreach ([['Mis vehículos',count($vehiculos),'bi-car-front','blue'],['Estacionamientos activos',count($activos),'bi-p-square','green'],['Total histórico pagado',$money($totalPagado),'bi-wallet2','purple']] as [$label,$value,$icon,$color]): ?>
<div class="col-12 col-md-4"><div class="stat-card <?= $h($color) ?>"><div class="stat-icon"><i class="bi <?= $h($icon) ?>"></i></div><div><small><?= $h($label) ?></small><h2><?= $h($value) ?></h2></div></div></div>
<?php endforeach; ?></div>
<section class="panel mb-4 p-3"><div class="panel-heading"><h2>Mi estacionamiento</h2></div>
<?php if(!$activos): ?><p>No tienes estacionamientos activos.</p><?php endif; ?>
<?php foreach($activos as $r): $duracion=(int)$r['horas_contratadas']*3600; $transcurrido=(int)$r['segundos']; $restante=max(0,$duracion-$transcurrido); $extra=max(0,(int)ceil($transcurrido/3600)-(int)$r['horas_contratadas'])*(float)$r['precio_hora']; ?>
<article class="cliente-estancia border rounded p-3 mb-3"><div class="d-flex justify-content-between flex-wrap gap-2"><h3 class="h5">Espacio <?= $h($r['numero']) ?> · <?= $h($r['placa']) ?></h3><span class="badge text-bg-info"><?= $h($r['estado_pago']) ?></span></div>
<p>Folio: <?= $h($r['folio']) ?> · Entrada: <?= $h($r['entrada']) ?></p>
<div class="row g-3"><div class="col-md-4"><small>Tiempo restante</small><div class="h3 cliente-contador" data-restante="<?= $restante ?>"><?= sprintf('%02d:%02d:%02d',intdiv($restante,3600),intdiv($restante%3600,60),$restante%60) ?></div></div><div class="col-md-4"><small>Importe contratado</small><div class="h4"><?= $money($r['total']) ?></div></div><div class="col-md-4"><small>Excedente estimado al cargar</small><div class="h4"><?= $money($extra) ?></div></div></div>
<div class="progress mb-2" role="progressbar" aria-label="Tiempo restante" aria-valuenow="<?= (int)round(100*$restante/max(1,$duracion)) ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:<?= (int)round(100*$restante/max(1,$duracion)) ?>%"></div></div>
<small>El importe definitivo se calcula al registrar la salida.</small></article>
<?php endforeach; ?>
</section>
<section class="panel p-3 mb-4"><div class="panel-heading"><h2>Accesos rápidos</h2></div><div class="row g-3">
<?php foreach ([['Mi credencial','credencial.php','bi-qr-code'],['Mis vehículos','vehiculos.php','bi-car-front'],['Estacionarme','estacionamiento.php','bi-p-square'],['Mis pagos','pagos.php','bi-wallet2'],['Mis tickets','tickets.php','bi-receipt'],['Mi historial','historial.php','bi-clock-history']] as [$label,$file,$icon]): $ready=is_file(__DIR__.'/'.$file)&&filesize(__DIR__.'/'.$file)>0; ?>
<div class="col-6 col-lg-4"><a class="btn btn-outline-info w-100 py-3 cliente-acceso<?= $ready?'':' disabled' ?>" href="<?= $ready?$h($base.'cliente/'.$file):'#' ?>" <?= $ready?'':'aria-disabled="true" tabindex="-1"' ?>><i class="bi <?= $h($icon) ?> d-block fs-3"></i><?= $h($label) ?></a></div>
<?php endforeach; ?></div></section>
<section class="panel p-3"><div class="panel-heading"><h2>Movimientos recientes</h2></div><div class="table-responsive"><table class="table table-dark align-middle"><thead><tr><th>Folio</th><th>Placa</th><th>Entrada</th><th>Estado</th><th>Total</th></tr></thead><tbody>
<?php foreach(array_slice($registros,0,5) as $r): ?><tr><td><?= $h($r['folio']) ?></td><td><?= $h($r['placa']) ?></td><td><?= $h($r['entrada']) ?></td><td><?= $h($r['estado_registro']) ?></td><td><?= $money($r['total']) ?></td></tr><?php endforeach; ?>
<?php if(!$registros): ?><tr><td colspan="5">Sin movimientos todavía.</td></tr><?php endif; ?></tbody></table></div></section>
<?php endif; ?>
<footer class="dashboard-footer mt-4">ONI ESTACIONAMIENTO · Pagos simulados</footer></div></main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $h($base) ?>assets/js/dashboard.js"></script>
<script src="<?= $h($base) ?>assets/js/cliente.js"></script>
<script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
