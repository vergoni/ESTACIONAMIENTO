<?php
require_once __DIR__.'/../includes/auth.php';
verificarRol('Administrador');
require_once __DIR__.'/../config/database.php';
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function campo($k){return isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : '';}
$f=[];foreach(['buscar','modulo','accion','desde','hasta'] as $k){$f[$k]=substr(campo($k),0,150);}
$error='';
foreach(['desde','hasta'] as $k){if($f[$k]!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$f[$k]) || !checkdate((int)substr($f[$k],5,2),(int)substr($f[$k],8,2),(int)substr($f[$k],0,4)))){$error='Fecha inválida.'; $f[$k]='';}}
if($f['desde'] && $f['hasta'] && $f['desde']>$f['hasta']){$error='La fecha inicial debe ser anterior o igual a la final.'; $f['desde']=$f['hasta']='';}
$cond=[];$params=[];
if($f['buscar']!==''){$cond[]='(u.usuario LIKE ? OR u.nombre LIKE ? OR b.accion LIKE ? OR b.descripcion LIKE ?)';$v='%'.$f['buscar'].'%';$params=array_merge($params,[$v,$v,$v,$v]);}
foreach(['modulo','accion'] as $k){if($f[$k]!==''){$cond[]='b.'.$k.' = ?';$params[]=$f[$k];}}
if($f['desde']){$cond[]='b.fecha >= ?';$params[]=$f['desde'].' 00:00:00';}
if($f['hasta']){$cond[]='b.fecha < DATE_ADD(?, INTERVAL 1 DAY)';$params[]=$f['hasta'];}
$base=' FROM bitacora b JOIN usuarios u ON u.id_usuario=b.id_usuario';
$where=$cond?' WHERE '.implode(' AND ',$cond):'';
$q=$pdo->prepare('SELECT COUNT(*)'.$base.$where);$q->execute($params);$total=(int)$q->fetchColumn();
$limite=25;$paginas=max(1,(int)ceil($total/$limite));$pagina=min($paginas,max(1,(int)campo('pagina')));$offset=($pagina-1)*$limite;
$q=$pdo->prepare('SELECT b.*,u.usuario,u.nombre'.$base.$where.' ORDER BY b.fecha DESC,b.id_bitacora DESC LIMIT '.$limite.' OFFSET '.$offset);$q->execute($params);$filas=$q->fetchAll();
$s=$pdo->query('SELECT COUNT(*) total, COALESCE(SUM(fecha >= CURRENT_DATE AND fecha < CURRENT_DATE + INTERVAL 1 DAY),0) hoy, COUNT(DISTINCT id_usuario) usuarios, COUNT(DISTINCT modulo) modulos FROM bitacora')->fetch();
$modulos=$pdo->query('SELECT DISTINCT modulo FROM bitacora ORDER BY modulo')->fetchAll(PDO::FETCH_COLUMN);
$acciones=$pdo->query('SELECT DISTINCT accion FROM bitacora ORDER BY accion')->fetchAll(PDO::FETCH_COLUMN);
function enlace($p,$f){return 'bitacora.php?'.http_build_query(array_merge($f,['pagina'=>$p]));}
function claseAccion($a){if(preg_match('/cancel|elimin|baja/i',$a))return 'danger';if(preg_match('/edit|modific|actualiz/i',$a))return 'warning';if(preg_match('/cre|alta|entrada|registr/i',$a))return 'success';return 'info';}
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bitácora | ONI ESTACIONAMIENTO</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="../assets/css/dashboard.css" rel="stylesheet"><link href="../assets/css/bitacora.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body>
<?php require __DIR__.'/../includes/sidebar.php'; ?>
<main class="main-content"><?php require __DIR__.'/../includes/header.php'; ?><div class="dashboard-content">
<section class="welcome-section mb-4"><span class="section-tag">AUDITORÍA DEL SISTEMA</span><h1>Bitácora del sistema</h1><p>Historial de operaciones registradas en ONI ESTACIONAMIENTO.</p></section>
<div class="row g-3 mb-4"><?php foreach([['Total de acciones','total','activity','blue'],['Acciones de hoy','hoy','calendar-check','green'],['Usuarios con actividad','usuarios','people','purple'],['Módulos registrados','modulos','layers','yellow']] as [$label,$key,$icon,$color]):?><div class="col-6 col-xl-3"><div class="stat-card <?=h($color)?>"><i class="bi bi-<?=h($icon)?>"></i><p><?=h($label)?></p><h2><?=h($s[$key])?></h2></div></div><?php endforeach;?></div>
<section class="panel mb-4"><div class="panel-heading"><h2>Filtros de búsqueda</h2></div><?php if($error):?><div class="alert alert-warning"><?=h($error)?></div><?php endif;?>
<form method="get" id="formBitacora" class="row g-3 filtros-bitacora" data-bs-theme="dark">
<div class="col-md-6"><label for="buscar" class="form-label">Usuario, acción o descripción</label><input id="buscar" name="buscar" class="form-control" maxlength="150" value="<?=h($f['buscar'])?>" placeholder="Buscar actividad..."></div>
<?php foreach(['modulo'=>['Módulo',$modulos],'accion'=>['Acción',$acciones]] as $k=>[$label,$opciones]):?><div class="col-md-3"><label class="form-label" for="<?=h($k)?>"><?=h($label)?></label><select class="form-select" name="<?=h($k)?>" id="<?=h($k)?>"><option value="">Todos</option><?php foreach($opciones as $v):?><option value="<?=h($v)?>" <?=$f[$k]===$v?'selected':''?>><?=h($v)?></option><?php endforeach;?></select></div><?php endforeach;?>
<?php foreach(['desde'=>'Desde','hasta'=>'Hasta'] as $k=>$label):?><div class="col-md-3"><label class="form-label" for="<?=$k?>"><?=$label?></label><input type="date" class="form-control" name="<?=$k?>" id="<?=$k?>" value="<?=h($f[$k])?>"></div><?php endforeach;?>
<div class="col-12 d-flex gap-2"><button class="btn btn-info"><i class="bi bi-search"></i> Buscar</button><a href="bitacora.php" class="btn btn-outline-light">Limpiar</a></div></form></section>
<section class="panel mb-4"><div class="panel-heading"><h2>Historial de actividad</h2><span><?=h($total)?> resultados</span></div><div class="table-responsive"><table class="table table-dark table-hover align-middle tabla-bitacora"><thead><tr><th>ID</th><th>Fecha y hora</th><th>Usuario</th><th>Módulo</th><th>Acción</th><th>Detalles</th></tr></thead><tbody>
<?php foreach($filas as $r):?><tr><td><?=h($r['id_bitacora'])?></td><td><?=h($r['fecha'])?></td><td><?=h($r['usuario'])?><br><small><?=h($r['nombre'])?></small></td><td><?=h($r['modulo'])?></td><td><span class="badge text-bg-<?=claseAccion($r['accion'])?>"><?=h($r['accion'])?></span></td><td><button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#modalBitacora" data-detalle="<?=h(json_encode($r,JSON_INVALID_UTF8_SUBSTITUTE))?>"><i class="bi bi-eye"></i> Ver</button></td></tr><?php endforeach;?>
<?php if(!$filas):?><tr><td colspan="6" class="text-center py-4">No hay acciones registradas para estos filtros.</td></tr><?php endif;?></tbody></table></div>
<nav class="d-flex flex-wrap align-items-center justify-content-between gap-2" aria-label="Paginación"><span>Página <?=$pagina?> de <?=$paginas?></span><div class="d-flex gap-2"><?php if($pagina>1):?><a class="btn btn-sm btn-outline-info" href="<?=h(enlace(1,$f))?>">Primera</a><a class="btn btn-sm btn-outline-info" href="<?=h(enlace($pagina-1,$f))?>">Anterior</a><?php endif;?><?php if($pagina<$paginas):?><a class="btn btn-sm btn-outline-info" href="<?=h(enlace($pagina+1,$f))?>">Siguiente</a><a class="btn btn-sm btn-outline-info" href="<?=h(enlace($paginas,$f))?>">Última</a><?php endif;?></div></nav></section>
<footer class="dashboard-footer"><i class="bi bi-shield-check"></i> ONI ESTACIONAMIENTO | Historial de solo lectura</footer></div></main>
<div class="modal fade" id="modalBitacora" tabindex="-1" aria-labelledby="tituloBitacora" aria-hidden="true" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="tituloBitacora">Detalle de la operación</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body" id="detalleBitacora"></div><div class="modal-footer"><button class="btn btn-outline-light" data-bs-dismiss="modal">Cerrar</button></div></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="../assets/js/dashboard.js"></script><script src="../assets/js/bitacora.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
