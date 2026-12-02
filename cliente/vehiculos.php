<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
verificarRol('Cliente');
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../modules/cliente_service.php';
header('Cache-Control: no-store');
$h=static fn($v): string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$base=rtrim(BASE_URL,'/').'/';
$vehiculos=[]; $activos=[]; $error='';
try {
    $vehiculos=cliVehiculos($pdo);
    foreach(cliRegistros($pdo) as $r) {
        if($r['estado_registro']==='Activo') $activos[(int)$r['id_vehiculo']]=$r;
    }
} catch(Throwable $e) {
    error_log('ONI ESTACIONAMIENTO vehiculos cliente: '.$e->getMessage());
    $error='No fue posible consultar tus vehículos. Comprueba que tu cuenta esté activa.';
    $vehiculos=[]; $activos=[];
}
$ready=is_file(__DIR__.'/estacionamiento.php') && filesize(__DIR__.'/estacionamiento.php')>0;
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mis vehículos | ONI ESTACIONAMIENTO</title>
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
<section class="welcome-section mb-4"><span class="section-tag">MI ESTACIONAMIENTO</span><h1>Mis vehículos</h1><p>Consulta tus vehículos registrados y su estado actual.</p></section>
<?php if($error): ?><div class="alert alert-warning" role="alert"><?= $h($error) ?></div><?php else: ?>
<div class="row g-3 mb-4">
<?php foreach([['Registrados',count($vehiculos),'bi-car-front','blue'],['Estacionados',count($activos),'bi-p-square','green'],['Sin estacionamiento activo',max(0,count($vehiculos)-count($activos)),'bi-car-front-fill','purple']] as [$label,$value,$icon,$color]): ?>
<div class="col-12 col-md-4"><div class="stat-card <?= $h($color) ?>"><div class="stat-icon"><i class="bi <?= $h($icon) ?>"></i></div><div><small><?= $h($label) ?></small><h2><?= $h($value) ?></h2></div></div></div>
<?php endforeach; ?></div>
<section class="panel p-3 mb-4"><div class="panel-heading"><h2>Vehículos registrados</h2></div>
<?php if(!$vehiculos): ?><p>No tienes vehículos registrados. Solicita al administrador que registre uno en tu cuenta.</p><?php endif; ?>
<div class="row g-3">
<?php foreach($vehiculos as $v): $r=$activos[(int)$v['id_vehiculo']]??null; $icon=match($v['tipo']){'Motocicleta'=>'bi-bicycle','Camioneta'=>'bi-truck',default=>'bi-car-front-fill'}; ?>
<div class="col-12 col-md-6 col-xl-4"><article class="cliente-vehiculo border rounded p-3 h-100 d-flex flex-column gap-2">
<div class="d-flex align-items-center justify-content-between gap-2"><i class="bi <?= $h($icon) ?> fs-1 text-info" aria-hidden="true"></i><span class="badge <?= $r?'text-bg-success':'text-bg-secondary' ?>"><?= $r?'Estacionado':'Sin estancia activa' ?></span></div>
<h3 class="h4 mb-0"><?= $h($v['placa']) ?></h3><p class="mb-1"><?= $h($v['tipo']) ?></p>
<dl class="row mb-2"><dt class="col-5">Marca</dt><dd class="col-7"><?= $h($v['marca']?:'No registrada') ?></dd><dt class="col-5">Modelo</dt><dd class="col-7"><?= $h($v['modelo']?:'No registrado') ?></dd><dt class="col-5">Color</dt><dd class="col-7"><?= $h($v['color']?:'No registrado') ?></dd></dl>
<?php if($r): ?><div class="border rounded p-2"><strong>Espacio <?= $h($r['numero']) ?></strong><div>Folio: <?= $h($r['folio']) ?></div><div>Entrada: <?= $h($r['entrada']) ?></div><div>Pago: <?= $h($r['estado_pago']) ?></div></div><?php endif; ?>
<a class="btn btn-outline-info mt-auto<?= $ready?'':' disabled' ?>" href="<?= $ready?$h($base.'cliente/estacionamiento.php'):'#' ?>" <?= $ready?'':'aria-disabled="true" tabindex="-1"' ?>><?= $r?'Consultar estacionamiento':'Estacionarme' ?></a>
</article></div><?php endforeach; ?></div></section>
<p class="small">Para registrar otro vehículo o corregir sus datos, contacta al administrador.</p>
<?php endif; ?><footer class="dashboard-footer mt-4">ONI ESTACIONAMIENTO · Pagos simulados</footer></div></main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $h($base) ?>assets/js/dashboard.js"></script><script src="<?= $h($base) ?>assets/js/cliente.js"></script>
<script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
