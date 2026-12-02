<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
verificarRol('Cliente');
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../modules/cliente_service.php';
header('Cache-Control: no-store');
function historialCliente(PDO $pdo,array $f): array {
    $c=cliIdentidad($pdo);
    $where=['v.id_cliente=?']; $args=[$c['id_cliente']];
    foreach(['desde','hasta'] as $k){
        $d=$f[$k]??'';
        if(!is_string($d)) throw new InvalidArgumentException('Fecha invalida.');
        if($d==='') continue;
        $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$d);
        if(!$dt || $dt->format('Y-m-d')!==$d || $d<'1000-01-01' || $d>'9999-12-30') throw new InvalidArgumentException('Fecha invalida.');
        $where[]=$k==='desde'?'r.entrada>=?':'r.entrada<?';
        $args[]=$k==='desde'?$d:$dt->modify('+1 day')->format('Y-m-d');
    }
    if(!empty($f['desde'])&&!empty($f['hasta'])&&$f['desde']>$f['hasta']) throw new InvalidArgumentException('Intervalo de fechas invalido.');
    $placa=$f['placa']??''; $estado=$f['estado']??'';
    if(!is_string($placa)||strlen($placa)>15||!is_string($estado)||!in_array($estado,['','Activo','Finalizado','Cancelado'],true)) throw new InvalidArgumentException('Filtro invalido.');
    if($placa!==''){ $where[]='v.placa=?'; $args[]=$placa; }
    if($estado!==''){ $where[]='r.estado_registro=?'; $args[]=$estado; }
    $from=' FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo JOIN espacios e ON e.id_espacio=r.id_espacio WHERE '.implode(' AND ',$where);
    $stats=cliQuery($pdo,"SELECT COUNT(*) AS cantidad, COALESCE(SUM(CASE WHEN r.estado_registro<>'Cancelado' THEN r.descuento ELSE 0 END),0) AS descuento, COALESCE(SUM(CASE WHEN r.estado_registro<>'Cancelado' THEN r.excedente ELSE 0 END),0) AS excedente, COALESCE(SUM(CASE WHEN r.estado_registro<>'Cancelado' THEN r.total ELSE 0 END),0) AS total".$from,$args)->fetch(PDO::FETCH_ASSOC);
    $rows=cliQuery($pdo,'SELECT r.*,v.placa,e.numero'.$from.' ORDER BY r.entrada DESC,r.id_registro DESC LIMIT 5000',$args)->fetchAll(PDO::FETCH_ASSOC);
    return ['cliente'=>$c,'stats'=>$stats,'rows'=>$rows];
}
// Permite reutilizar las mismas consultas desde reporte_pdf.php sin emitir HTML.
if(defined('CLIENTE_HISTORIAL_SOLO_DATOS') && CLIENTE_HISTORIAL_SOLO_DATOS) return;
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$m=static fn($v)=>'$'.number_format((float)$v,2);
$base=rtrim(BASE_URL,'/').'/';
$f=[]; foreach(['desde','hasta','placa','estado'] as $k) $f[$k]=is_string($_GET[$k]??'')?trim($_GET[$k]??''):'';
$error=''; $data=[]; $vehiculos=[];
try{$data=historialCliente($pdo,$f);$vehiculos=cliVehiculos($pdo);}catch(InvalidArgumentException $e){$error=$e->getMessage();}catch(Throwable $e){error_log('ONI historial: '.$e->getMessage());$error='No fue posible consultar tu historial.';}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mi historial | ONI ESTACIONAMIENTO</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?= $h($base) ?>assets/css/dashboard.css" rel="stylesheet"><link href="<?= $h($base) ?>assets/css/cliente.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body class="cliente-body">
<?php require __DIR__.'/../includes/sidebar_cliente.php'; ?><main class="main-content"><?php require __DIR__.'/../includes/header_cliente.php'; ?><div class="dashboard-content cliente-content">
<section class="welcome-section mb-4"><span class="section-tag">MI ESTACIONAMIENTO</span><h1>Mi historial</h1><p>Consulta tus estancias y sus importes registrados.</p></section>
<?php if($error): ?><div class="alert alert-warning"><?= $h($error) ?></div><?php endif; ?>
<section class="panel p-3 mb-4"><form method="get" id="formHistorial" class="row g-3"><div class="col-md-3"><label for="desde" class="form-label">Desde (entrada)</label><input type="date" class="form-control" id="desde" name="desde" value="<?= $h($f['desde']) ?>"></div><div class="col-md-3"><label for="hasta" class="form-label">Hasta (entrada)</label><input type="date" class="form-control" id="hasta" name="hasta" value="<?= $h($f['hasta']) ?>"></div><div class="col-md-3"><label for="placa" class="form-label">Vehiculo</label><select class="form-select" id="placa" name="placa"><option value="">Todos</option><?php foreach($vehiculos as $v): ?><option value="<?= $h($v['placa']) ?>" <?= $f['placa']===$v['placa']?'selected':'' ?>><?= $h($v['placa']) ?></option><?php endforeach; ?></select></div><div class="col-md-3"><label for="estado" class="form-label">Estado</label><select class="form-select" id="estado" name="estado"><option value="">Todos</option><?php foreach(['Activo','Finalizado','Cancelado'] as $e): ?><option <?= $f['estado']===$e?'selected':'' ?>><?= $h($e) ?></option><?php endforeach; ?></select></div><div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-info" type="submit"><i class="bi bi-search"></i> Filtrar</button><a class="btn btn-outline-secondary" href="historial.php">Limpiar</a><?php if(!$error && is_file(__DIR__.'/reporte_pdf.php') && filesize(__DIR__.'/reporte_pdf.php')>0): ?><a class="btn btn-outline-info" href="reporte_pdf.php?<?= $h(http_build_query($f)) ?>"><i class="bi bi-file-earmark-pdf"></i> Exportar PDF</a><?php endif; ?></div></form></section>
<?php if(!$error): ?><div class="row g-3 mb-4"><?php foreach([['Estancias',$data['stats']['cantidad'],'blue'],['Descuentos',$m($data['stats']['descuento']),'green'],['Excedentes registrados',$m($data['stats']['excedente']),'yellow'],['Importe registrado',$m($data['stats']['total']),'purple']] as [$label,$value,$color]): ?><div class="col-6 col-lg-3"><div class="stat-card <?= $h($color) ?>"><div><small><?= $h($label) ?></small><h2><?= $h($value) ?></h2></div></div></div><?php endforeach; ?></div>
<section class="panel p-3"><div class="panel-heading"><h2>Mis estancias</h2></div><p>Importes registrados, no necesariamente pagados. Los totales monetarios excluyen cancelaciones.</p><?php if($data['stats']['cantidad']>5000): ?><div class="alert alert-info">Se muestran los 5000 registros mas recientes. Los totales incluyen todo el intervalo.</div><?php endif; ?><div class="table-responsive"><table class="table table-dark align-middle"><thead><tr><?php foreach(['Folio','Placa','Espacio','Entrada','Salida','Horas contratadas','Horas cobradas','Descuento','Excedente','Total','Pago','Estado'] as $t): ?><th><?= $h($t) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($data['rows'] as $r): ?><tr><?php foreach(['folio','placa','numero','entrada','salida','horas_contratadas','horas_cobradas'] as $k): ?><td><?= $h($r[$k]??'—') ?></td><?php endforeach; ?><?php foreach(['descuento','excedente','total'] as $k): ?><td><?= $m($r[$k]) ?></td><?php endforeach; ?><td><?= $h($r['estado_pago']) ?></td><td><?= $h($r['estado_registro']) ?></td></tr><?php endforeach; ?><?php if(!$data['rows']): ?><tr><td colspan="12" class="text-center">No hay estancias para estos filtros.</td></tr><?php endif; ?></tbody></table></div></section><?php endif; ?>
<footer class="dashboard-footer mt-4">ONI ESTACIONAMIENTO · Pagos simulados</footer></div></main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= $h($base) ?>assets/js/dashboard.js"></script><script src="<?= $h($base) ?>assets/js/cliente.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
