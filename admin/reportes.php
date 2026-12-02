<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../modules/reporte_service.php';
verificarRol('Administrador');
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function dinero($v){return '$'.number_format((float)$v,2);}
$error='';
try { $d=reporte_datos($pdo,$_GET); }
catch(InvalidArgumentException $e){$error=$e->getMessage();$d=reporte_datos($pdo,[]);}
$f=$d['f'];$s=$d['resumen'];$p=$d['periodos'];
$pdf='reporte_pdf.php?'.http_build_query($f);
$graficas=array_intersect_key($d,array_flip(['ingresos','clientes','vehiculos','ocupacion']));
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reportes | ONI ESTACIONAMIENTO</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="../assets/css/dashboard.css" rel="stylesheet"><link href="../assets/css/reportes.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body>
<?php require __DIR__.'/../includes/sidebar.php'; ?>
<main class="main-content"><?php require __DIR__.'/../includes/header.php'; ?><div class="dashboard-content">
<section class="welcome-section mb-4"><span class="section-tag">INTELIGENCIA OPERATIVA</span><h1>Reportes y estadísticas</h1><p>Consulta el rendimiento y los movimientos de ONI ESTACIONAMIENTO.</p></section>
<?php if($error):?><div class="alert alert-warning"><?=h($error)?> Se muestran los filtros predeterminados.</div><?php endif;?>
<section class="panel mb-4"><div class="panel-heading"><h2>Filtros del reporte</h2></div>
<form method="get" class="row g-3 filtros-reportes" id="formReporte" data-bs-theme="dark">
<?php foreach(['desde'=>'Desde','hasta'=>'Hasta','nombre'=>'Nombre del cliente','rfc'=>'RFC','placa'=>'Placa','folio'=>'Folio'] as $k=>$label):?>
<div class="col-md-4 col-xl-3"><label class="form-label" for="<?=h($k)?>"><?=h($label)?></label><input class="form-control" id="<?=h($k)?>" name="<?=h($k)?>" type="<?=in_array($k,['desde','hasta'])?'date':'text'?>" value="<?=h($f[$k])?>" maxlength="150"></div><?php endforeach;?>
<div class="col-md-4 col-xl-3"><label class="form-label" for="tipo_cliente">Tipo de cliente</label><select class="form-select" name="tipo_cliente" id="tipo_cliente"><?php foreach([''=>'Todos','Anonimo'=>'Anónimo','Pensionado'=>'Pensionado'] as $v=>$label):?><option value="<?=h($v)?>" <?=$f['tipo_cliente']===$v?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></div>
<div class="col-md-4 col-xl-3"><label class="form-label" for="operador">Operador de entrada</label><select class="form-select" name="operador" id="operador"><option value="">Todos</option><?php foreach($d['operadores'] as $o):?><option value="<?=h($o['id_operador'])?>" <?=(string)$o['id_operador']===$f['operador']?'selected':''?>><?=h($o['nombre'].' — '.$o['numero_empleado'])?></option><?php endforeach;?></select></div>
<div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-info" type="submit"><i class="bi bi-search"></i> Aplicar filtros</button><a class="btn btn-outline-light" href="reportes.php">Limpiar</a><a class="btn btn-outline-info" href="<?=h($pdf)?>"><i class="bi bi-file-earmark-pdf"></i> Exportar PDF</a></div></form></section>
<div class="row g-3 mb-4"><?php foreach([['Ingresos del intervalo',dinero($s['ingresos']),'wallet2','green'],['Registros',$s['registros'],'car-front','blue'],['Clientes',$s['clientes'],'people','purple'],['Descuentos',dinero($s['descuentos']),'percent','yellow']] as [$label,$val,$icon,$color]):?><div class="col-6 col-xl-3"><div class="stat-card <?=$color?>"><i class="bi bi-<?=$icon?>"></i><p><?=h($label)?></p><h2><?=h($val)?></h2></div></div><?php endforeach;?></div>
<section class="panel mb-4"><div class="panel-heading"><h2>Ingresos por periodo actual</h2></div><div class="row g-3"><?php foreach(['hoy'=>'Hoy','semana'=>'Esta semana','mes'=>'Este mes'] as $k=>$label):?><div class="col-md-4"><div class="periodo-reporte"><small><?=h($label)?></small><h3><?=h(dinero($p[$k]??0))?></h3></div></div><?php endforeach;?></div><p class="small mt-3 mb-0">Pagos realizados; estos periodos conservan los filtros de cliente, vehículo y operador, pero no el intervalo de fechas.</p></section>
<div class="row g-3 mb-4"><?php foreach(['graficaIngresos'=>'Ingresos por fecha de pago','graficaClientes'=>'Distribución de clientes','graficaVehiculos'=>'Registros por tipo de vehículo','graficaOcupacion'=>'Ocupación actual global'] as $id=>$label):?><div class="col-lg-6"><section class="panel h-100"><div class="panel-heading"><h2><?=h($label)?></h2></div><div class="grafica-reporte" style="height:280px"><canvas id="<?=h($id)?>" role="img" aria-label="<?=h($label)?>"></canvas></div></section></div><?php endforeach;?></div>
<p id="avisoGraficas" class="small" role="status"></p>
<section class="panel mb-4"><div class="panel-heading"><h2>Historial de registros</h2><span><?=h(count($d['registros']))?> resultados visibles</span></div>
<p class="small">Activos: <?=h($s['activos'])?> · Finalizados: <?=h($s['finalizados'])?> · Cancelados: <?=h($s['cancelados'])?>. Los registros se filtran por fecha de entrada; los ingresos por fecha de pago.</p>
<?php if($d['truncado']):?><div class="alert alert-warning">Se muestran los primeros 5,000 registros. Acota las fechas para consultar el resto. Los totales no están limitados.</div><?php endif;?>
<div class="table-responsive"><table class="table table-dark table-hover tabla-reportes"><thead><tr><th>Folio</th><th>Cliente / RFC</th><th>Placa / tipo</th><th>Espacio</th><th>Entrada</th><th>Salida</th><th>Horas</th><th>Descuento</th><th>Total</th><th>Pago</th><th>Registro</th><th>PDF</th></tr></thead><tbody id="listaReportes">
<?php foreach($d['registros'] as $r):?><tr><td><?=h($r['folio'])?></td><td><?=h($r['cliente'])?><br><small><?=h($r['rfc']??'')?></small></td><td><?=h($r['placa'])?><br><small><?=h($r['tipo_vehiculo'])?></small></td><td><?=h($r['espacio'])?></td><td><?=h($r['entrada'])?></td><td><?=h($r['salida']??'—')?></td><td><?=h($r['horas_cobradas'])?></td><td><?=h(dinero($r['descuento']))?></td><td><?=h(dinero($r['total']))?></td><td><?=h($r['estado_pago'])?></td><td><?=h($r['estado_registro'])?></td><td><a class="btn btn-sm btn-outline-info" href="<?=h('reporte_pdf.php?'.http_build_query(['id_registro'=>$r['id_registro']]))?>" aria-label="PDF individual"><i class="bi bi-file-earmark-pdf"></i></a></td></tr><?php endforeach;?>
<?php if(!$d['registros']):?><tr><td colspan="12" class="text-center">No hay registros para estos filtros.</td></tr><?php endif;?></tbody></table></div></section>
<footer class="dashboard-footer">ONI ESTACIONAMIENTO © 2026 | Reportes de pagos simulados</footer></div></main>
<script type="application/json" id="datosReportes"><?=json_encode($graficas,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js"></script><script src="../assets/js/dashboard.js"></script><script src="../assets/js/reportes.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
