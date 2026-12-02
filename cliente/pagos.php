<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
verificarRol('Cliente');
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../modules/cliente_service.php';
header('Cache-Control: no-store, private');
$h=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$base=rtrim(BASE_URL,'/').'/';
$money=static fn($v):string=>'$'.number_format((float)$v,2);
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  if(!$id||($_POST['accion']??'')!=='pagar')throw new RuntimeException('Solicitud no válida.');
  cliOperacion($pdo,'pagar',$id,(string)($_POST['csrf']??''));
  $_SESSION['flash_pagos_cliente']=['success','Pago simulado registrado.'];
 }catch(Throwable $e){error_log('ONI ESTACIONAMIENTO pagos cliente: '.$e->getMessage());$_SESSION['flash_pagos_cliente']=['danger',($e instanceof RuntimeException&&!($e instanceof PDOException))?$e->getMessage():'No fue posible completar el pago.'];}
 header('Location: '.$base.'cliente/pagos.php',true,303);exit;
}
$flash=$_SESSION['flash_pagos_cliente']??null;unset($_SESSION['flash_pagos_cliente']);
$error='';$pagos=[];$pendientes=[];$total=0;$extra=0;$saldo=0;$csrf='';
try{
 cliIdentidad($pdo);$csrf=cliCsrf();$pagos=cliPagos($pdo);$abonado=[];
 foreach($pagos as $p){if($p['estado']!=='Pagado')continue;$m=cliCentavos($p['monto']);$total+=$m;$abonado[$p['id_registro']]=($abonado[$p['id_registro']]??0)+$m;if($p['concepto']==='Excedente')$extra+=$m;}
 foreach(cliRegistros($pdo) as $r){if($r['estado_registro']!=='Activo'||$r['estado_pago']!=='Pendiente')continue;$r['saldo']=max(0,cliCentavos($r['total'])-($abonado[$r['id_registro']]??0));$saldo+=$r['saldo'];$pendientes[]=$r;}
}catch(Throwable $e){error_log('ONI ESTACIONAMIENTO pagos cliente: '.$e->getMessage());$error='No fue posible consultar tus pagos. Comprueba que tu cuenta esté activa.';}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mis pagos | ONI ESTACIONAMIENTO</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?= $h($base) ?>assets/css/dashboard.css" rel="stylesheet"><link href="<?= $h($base) ?>assets/css/cliente.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body class="cliente-body">
<?php require __DIR__.'/../includes/sidebar_cliente.php'; ?><main class="main-content"><?php require __DIR__.'/../includes/header_cliente.php'; ?><div class="dashboard-content cliente-content">
<section class="welcome-section mb-4"><span class="section-tag">MI ESTACIONAMIENTO</span><h1>Mis pagos</h1><p>Consulta tus movimientos y liquida tus estancias. Todos los pagos son simulados.</p></section>
<?php if($flash): ?><div class="alert alert-<?= $h($flash[0]) ?>" role="status"><?= $h($flash[1]) ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-warning"><?= $h($error) ?></div><?php else: ?>
<div class="row g-3 mb-4"><?php foreach([['Total pagado',$total,'wallet2','green'],['Saldo contratado pendiente',$saldo,'clock','yellow'],['Excedentes pagados',$extra,'cash-stack','blue']] as $s): ?><div class="col-md-4"><article class="stat-card <?= $h($s[3]) ?> p-3"><i class="bi bi-<?= $h($s[2]) ?>"></i><p><?= $h($s[0]) ?></p><h2><?= $money($s[1]/100) ?></h2></article></div><?php endforeach; ?></div>
<section class="panel p-3 mb-4"><div class="panel-heading"><h2>Pagos pendientes</h2></div><p>Los excedentes se liquidan al registrar la salida en Estacionarme.</p><?php if(!$pendientes): ?><p>No tienes pagos contratados pendientes.</p><?php endif; ?><div class="row g-3"><?php foreach($pendientes as $r): ?><div class="col-md-6"><article class="border rounded p-3"><h3 class="h5"><?= $h($r['placa'].' · '.$r['numero']) ?></h3><p>Folio: <?= $h($r['folio']) ?><br>Saldo: <?= $money($r['saldo']/100) ?></p><form method="post" data-confirmar-pago><input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="accion" value="pagar"><input type="hidden" name="id" value="<?= $h($r['id_registro']) ?>"><button class="btn btn-success" type="submit">Realizar pago</button></form></article></div><?php endforeach; ?></div></section>
<section class="panel p-3 mb-4"><div class="panel-heading"><h2>Historial de pagos</h2></div><div class="row g-2 mb-3"><div class="col-md-6"><label for="buscarPagoCliente" class="form-label">Buscar placa o folio</label><input id="buscarPagoCliente" class="form-control" type="search"></div><div class="col-md-3"><label for="conceptoPagoCliente" class="form-label">Concepto</label><select id="conceptoPagoCliente" class="form-select"><option value="">Todos</option><option>Estacionamiento</option><option>Excedente</option></select></div><div class="col-md-3"><label for="estadoPagoCliente" class="form-label">Estado</label><select id="estadoPagoCliente" class="form-select"><option value="">Todos</option><option>Pagado</option><option>Cancelado</option></select></div></div>
<div class="table-responsive"><table class="table table-dark table-hover align-middle"><thead><tr><th>Fecha</th><th>Folio</th><th>Placa</th><th>Concepto</th><th>Importe</th><th>Estado</th></tr></thead><tbody id="listaPagosCliente"><?php foreach($pagos as $p): ?><tr data-pago data-concepto="<?= $h($p['concepto']) ?>" data-estado="<?= $h($p['estado']) ?>" data-busqueda="<?= $h($p['folio'].' '.$p['placa']) ?>"><td><?= $h($p['fecha_pago']) ?></td><td><?= $h($p['folio']) ?></td><td><?= $h($p['placa']) ?></td><td><?= $h($p['concepto']) ?></td><td><?= $money($p['monto']) ?></td><td><span class="badge <?= $p['estado']==='Pagado'?'text-bg-success':'text-bg-secondary' ?>"><?= $h($p['estado']) ?></span></td></tr><?php endforeach; ?><tr id="sinPagosCliente" <?= $pagos?'hidden':'' ?>><td colspan="6" class="text-center">No hay pagos que coincidan.</td></tr></tbody></table></div></section>
<?php endif; ?><footer class="dashboard-footer">ONI ESTACIONAMIENTO · Pagos simulados · No es un comprobante fiscal</footer></div></main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= $h($base) ?>assets/js/dashboard.js"></script><script src="<?= $h($base) ?>assets/js/cliente.js"></script><script>
(()=>{const q=id=>document.getElementById(id),b=q('buscarPagoCliente'),c=q('conceptoPagoCliente'),s=q('estadoPagoCliente');if(b&&c&&s){const filtrar=()=>{let n=0;document.querySelectorAll('[data-pago]').forEach(r=>{const ok=r.dataset.busqueda.toLowerCase().includes(b.value.trim().toLowerCase())&&(!c.value||r.dataset.concepto===c.value)&&(!s.value||r.dataset.estado===s.value);r.hidden=!ok;if(ok)n++;});q('sinPagosCliente').hidden=n>0;};b.addEventListener('input',filtrar);c.addEventListener('change',filtrar);s.addEventListener('change',filtrar);}document.querySelectorAll('[data-confirmar-pago]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm('¿Confirmas el pago simulado?'))e.preventDefault();}));})();
</script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
