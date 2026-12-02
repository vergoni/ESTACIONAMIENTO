<?php
require_once __DIR__.'/../includes/auth.php';
verificarRol('Operador');
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../modules/asistencia_service.php';
$uid=(int)$_SESSION['id_usuario'];
function opH($v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function opQuery(PDO $pdo,string $sql,array $args=[]): array { $q=$pdo->prepare($sql); $q->execute($args); return $q->fetchAll(PDO::FETCH_ASSOC); }
try { $operador=asistenciaOperador($pdo,$uid); } catch(RuntimeException $e) { http_response_code(403); exit('Operador no disponible.'); }
$actual=asistenciaActual($pdo,$uid); $aviso=''; $turno=null;
try { $turno=$actual ?: asistenciaTurno($pdo,$uid); } catch(RuntimeException $e) { $aviso=$e->getMessage(); }
$espacios=opQuery($pdo,'SELECT numero,estado FROM espacios ORDER BY numero');
$libres=count(array_filter($espacios,fn($e)=>$e['estado']==='Disponible'));
$entradas=0; $salidas=0; $ingresos=0; $recientes=[];
if($actual){
 $inicio=$actual['entrada_real']; $fin=$pdo->query('SELECT NOW()')->fetchColumn();
 $entradas=opQuery($pdo,'SELECT COUNT(*) AS n FROM registros WHERE id_usuario_entrada=? AND entrada BETWEEN ? AND ? AND estado_registro<>\'Cancelado\'',[$uid,$inicio,$fin])[0]['n'];
 $salidas=opQuery($pdo,'SELECT COUNT(*) AS n FROM registros WHERE id_usuario_salida=? AND salida BETWEEN ? AND ? AND estado_registro=\'Finalizado\'',[$uid,$inicio,$fin])[0]['n'];
 $ingresos=opQuery($pdo,"SELECT COALESCE(SUM(monto),0) AS n FROM pagos WHERE id_usuario=? AND estado='Pagado' AND fecha_pago BETWEEN ? AND ?",[$uid,$inicio,$fin])[0]['n'];
 $recientes=opQuery($pdo,'SELECT r.folio,v.placa,e.numero,r.entrada,r.estado_registro FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo JOIN espacios e ON e.id_espacio=r.id_espacio WHERE (r.id_usuario_entrada=? AND r.entrada BETWEEN ? AND ?) OR (r.id_usuario_salida=? AND r.salida BETWEEN ? AND ?) ORDER BY r.id_registro DESC LIMIT 10',[$uid,$inicio,$fin,$uid,$inicio,$fin]);
}
$base=rtrim(BASE_URL,'/').'/';
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Operador | ONI ESTACIONAMIENTO</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?=opH($base)?>assets/css/dashboard.css" rel="stylesheet"><link href="<?=opH($base)?>assets/css/operador.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body>
<?php require __DIR__.'/../includes/sidebar_operador.php'; ?>
<main class="main-content"><?php require __DIR__.'/../includes/header_operador.php'; ?>
<div class="dashboard-content operador-content">
<section class="welcome-section mb-4"><span class="section-tag">ESTACIÓN DE TRABAJO</span><h1>Bienvenido, <?=opH($_SESSION['nombre']??'Operador')?></h1><p class="text-secondary">Empleado <?=opH($operador['numero_empleado'])?> · Panel operativo</p></section>
<?php if($aviso): ?><div class="alert alert-warning"><?=opH($aviso)?></div><?php endif; ?>
<section class="panel p-4 mb-4"><h2 class="h5"><i class="bi bi-clock me-2"></i>Mi turno</h2>
<?php if($turno): ?><p class="mb-1"><?=opH($turno['turno']??$turno['nombre'])?> · <?=opH($turno['entrada_programada'])?> — <?=opH($turno['salida_programada'])?></p><?php else: ?><p>No hay turno disponible en este horario.</p><?php endif; ?>
<p class="<?= $actual?'text-success':'text-warning' ?>"><?= $actual?'Turno en curso · '.opH($actual['estado']):'Sin turno iniciado' ?></p>
<?php if(is_file(__DIR__.'/asistencia.php') && filesize(__DIR__.'/asistencia.php')>0): ?><a class="btn btn-outline-info" href="asistencia.php"><i class="bi bi-qr-code-scan me-2"></i><?= $actual?'Finalizar turno':'Registrar asistencia' ?></a><?php endif; ?></section>
<div class="row g-3 mb-4">
<?php foreach([['Entradas',$entradas,'bi-car-front','blue'],['Salidas',$salidas,'bi-box-arrow-right','purple'],['Recaudación','$'.number_format((float)$ingresos,2),'bi-wallet2','green'],['Disponibles',$libres.' / '.count($espacios),'bi-p-square','yellow']] as [$label,$value,$icon,$color]): ?>
<div class="col-6 col-xl-3"><div class="stat-card <?=opH($color)?> p-3 h-100"><i class="bi <?=opH($icon)?> fs-4"></i><div class="small"><?=opH($label)?></div><div class="fs-3 fw-bold"><?=opH($value)?></div></div></div><?php endforeach; ?></div>
<?php if(!$actual): ?><p class="text-secondary small">Inicia tu turno para consultar tus operaciones y recaudación.</p><?php endif; ?>
<section class="panel p-4 mb-4"><h2 class="h5 mb-3">Disponibilidad actual</h2><div class="row g-2">
<?php foreach($espacios as $e): $color=match($e['estado']){'Disponible'=>'success','Ocupado'=>'danger',default=>'warning'}; ?><div class="col-4 col-md-3 col-xl-2"><div class="border border-<?=$color?> rounded p-3 text-center text-<?=$color?>"><i class="bi bi-car-front fs-4"></i><div><?=opH($e['numero'])?></div><small><?=opH($e['estado'])?></small></div></div><?php endforeach; ?></div></section>
<section class="panel p-4 mb-4"><h2 class="h5">Accesos rápidos</h2><div class="row g-2"><?php foreach([['asistencia.php','Mi asistencia','bi-person-check'],['registros.php','Registros','bi-car-front'],['tickets.php','Tickets','bi-qr-code'],['reportes.php','Mis reportes','bi-bar-chart']] as [$file,$label,$icon]): $ready=is_file(__DIR__.'/'.$file)&&filesize(__DIR__.'/'.$file)>0; ?><div class="col-6 col-lg-3"><a class="btn btn-outline-info w-100 <?=$ready?'':'disabled'?>" href="<?=$ready?opH($file):'#'?>" <?=$ready?'':'aria-disabled="true" tabindex="-1"'?>><i class="bi <?=opH($icon)?> me-2"></i><?=opH($label)?></a></div><?php endforeach; ?></div></section>
<section class="panel p-4"><h2 class="h5">Mis operaciones recientes del turno</h2><div class="table-responsive"><table class="table table-dark table-hover align-middle"><thead><tr><th>Folio</th><th>Placa</th><th>Espacio</th><th>Entrada</th><th>Estado</th></tr></thead><tbody><?php foreach($recientes as $r): ?><tr><?php foreach(['folio','placa','numero','entrada','estado_registro'] as $k): ?><td><?=opH($r[$k])?></td><?php endforeach; ?></tr><?php endforeach; ?><?php if(!$recientes): ?><tr><td colspan="5" class="text-center text-secondary">Sin operaciones en el turno actual.</td></tr><?php endif; ?></tbody></table></div></section>
<footer class="dashboard-footer mt-4">ONI ESTACIONAMIENTO · Panel del operador</footer></div></main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?=opH($base)?>assets/js/dashboard.js"></script><script src="<?=opH($base)?>assets/js/operador.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
