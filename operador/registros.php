<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../config/database.php';
verificarRol('Operador');
require_once __DIR__.'/../modules/asistencia_service.php';
$uid=(int)$_SESSION['id_usuario'];
try { asistenciaOperador($pdo,$uid); } catch(RuntimeException $e) { http_response_code(403); exit('Operador no disponible.'); }
require_once __DIR__.'/../modules/ticket_service.php';
$_SESSION['csrf_registros_operador'] ??= bin2hex(random_bytes(32));
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function campo($k){return is_string($_POST[$k]??null)?trim($_POST[$k]):'';}
function q($pdo,$sql,$args=[]){$s=$pdo->prepare($sql);$s->execute($args);return $s;}
function token(){return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_registros_operador']).'">';}
function dinero($v){return '$'.number_format((float)$v,2);}
function importe($c){if($c<0||$c>9999999999)throw new RuntimeException('Importe fuera del límite permitido.');return number_format($c/100,2,'.','');}
function centavos($v){return (int)round((float)$v*100);}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!hash_equals($_SESSION['csrf_registros_operador'],campo('csrf_token')))throw new RuntimeException('Solicitud no válida.');
  $a=campo('accion');$uid=(int)$_SESSION['id_usuario'];
  $pdo->beginTransaction();
  q($pdo,'SELECT id_operador FROM operadores WHERE id_usuario=? FOR UPDATE',[$uid]);
  $turno=asistenciaActual($pdo,$uid);
  $ahora=$pdo->query('SELECT NOW()')->fetchColumn();
  if(!$turno || !$turno['entrada_real'] || $ahora<$turno['entrada_programada'] || $ahora>=$turno['salida_programada']) throw new RuntimeException('Debes tener un turno activo dentro del horario asignado.');
  $asistencia=(int)$turno['id_asistencia'];
  if($a==='entrada'){
   $placa=strtoupper(campo('placa'));$horas=filter_var(campo('horas'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>8760]]);
   if(!preg_match('/^[A-Z0-9-]{1,15}$/D',$placa)||$horas===false)throw new RuntimeException('Revisa la placa y las horas contratadas.');
   $v=q($pdo,'SELECT v.*,c.tipo_cliente,c.estado AS cliente_estado FROM vehiculos v JOIN clientes c ON c.id_cliente=v.id_cliente WHERE v.placa=? FOR UPDATE',[$placa])->fetch();
   if(!$v||$v['cliente_estado']!=='Activo')throw new RuntimeException('Registra primero el vehículo en Clientes y verifica que su cliente esté activo.');
   if(q($pdo,"SELECT id_registro FROM registros WHERE id_vehiculo=? AND estado_registro='Activo' FOR UPDATE",[$v['id_vehiculo']])->fetch())throw new RuntimeException('Este vehículo ya está dentro.');
   $e=q($pdo,"SELECT e.id_espacio,t.id_tarifa,t.horas_minimas,t.precio_hora FROM espacios e JOIN tarifas t ON t.id_espacio=e.id_espacio AND t.estado='Activa' WHERE e.estado='Disponible' ORDER BY e.id_espacio,t.id_tarifa LIMIT 1 FOR UPDATE")->fetch();
   if(!$e)throw new RuntimeException('No hay espacios disponibles con tarifa activa.');
   $horas=max($horas,(int)$e['horas_minimas']);
   $d=q($pdo,"SELECT id_descuento,porcentaje FROM descuentos WHERE tipo_cliente=? AND estado='Activo' AND horas_desde<=? AND (horas_hasta IS NULL OR horas_hasta>=?) ORDER BY horas_desde DESC,id_descuento LIMIT 1",[$v['tipo_cliente'],$horas,$horas])->fetch();
   $sub=$horas*centavos($e['precio_hora']);$pct=$d['porcentaje']??0;$reb=(int)round($sub*(float)$pct/100);$total=$sub-$reb;
   $folio='ONI-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(6)));
   q($pdo,"INSERT INTO registros(folio,id_vehiculo,id_espacio,id_tarifa,id_descuento,id_asistencia,id_usuario_entrada,entrada,horas_contratadas,horas_cobradas,horas_minimas,precio_hora,porcentaje_descuento,subtotal,descuento,total) VALUES(?,?,?,?,?,?,?,NOW(),?,?,?,?,?,?,?,?)",[$folio,$v['id_vehiculo'],$e['id_espacio'],$e['id_tarifa'],$d['id_descuento']??null,$asistencia,$uid,$horas,$horas,$e['horas_minimas'],$e['precio_hora'],$pct,importe($sub),importe($reb),importe($total)]);
   $id=(int)$pdo->lastInsertId();
   q($pdo,"UPDATE espacios SET estado='Ocupado' WHERE id_espacio=?",[$e['id_espacio']]);
   $mensaje='Entrada registrada: '.$folio;
  }elseif(in_array($a,['pagar','salida'],true)){
   $id=filter_var(campo('id'),FILTER_VALIDATE_INT);if(!$id)throw new RuntimeException('Registro inválido.');
   $r=q($pdo,'SELECT *,GREATEST(0,TIMESTAMPDIFF(SECOND,entrada,NOW())) AS segundos FROM registros WHERE id_registro=? FOR UPDATE',[$id])->fetch();
   if(!$r||$r['estado_registro']!=='Activo')throw new RuntimeException('El registro ya no está activo.');
   $pagado=centavos(q($pdo,"SELECT COALESCE(SUM(monto),0) FROM pagos WHERE id_registro=? AND estado='Pagado'",[$id])->fetchColumn());
   $base=centavos($r['subtotal'])-centavos($r['descuento']);
   if($a==='pagar'){
    if($r['estado_pago']==='Pagado')throw new RuntimeException('El pago inicial ya fue realizado.');
    $saldo=max(0,$base-$pagado);
    q($pdo,"INSERT INTO pagos(id_registro,id_usuario,concepto,monto,estado) VALUES(?,?,'Estacionamiento',?,'Pagado')",[$id,$uid,importe($saldo)]);
    q($pdo,"UPDATE registros SET estado_pago='Pagado' WHERE id_registro=?",[$id]);$mensaje='Pago inicial simulado registrado.';
   }else{
    $horas=max((int)$r['horas_contratadas'],(int)ceil($r['segundos']/3600));
    $extra=($horas-(int)$r['horas_contratadas'])*centavos($r['precio_hora']);$total=$base+$extra;
    $saldoBase=max(0,$base-$pagado);$saldoExtra=max(0,$total-max($base,$pagado));
    if($r['estado_pago']!=='Pagado'||$saldoBase>0)q($pdo,"INSERT INTO pagos(id_registro,id_usuario,concepto,monto,estado) VALUES(?,?,'Estacionamiento',?,'Pagado')",[$id,$uid,importe($saldoBase)]);
    if($saldoExtra>0)q($pdo,"INSERT INTO pagos(id_registro,id_usuario,concepto,monto,estado) VALUES(?,?,'Excedente',?,'Pagado')",[$id,$uid,importe($saldoExtra)]);
    q($pdo,"UPDATE registros SET salida=NOW(),id_usuario_salida=?,horas_cobradas=?,excedente=?,total=?,estado_pago='Pagado',estado_registro='Finalizado' WHERE id_registro=?",[$uid,$horas,importe($extra),importe($total),$id]);
    q($pdo,"UPDATE espacios SET estado='Disponible' WHERE id_espacio=? AND estado='Ocupado'",[$r['id_espacio']]);$mensaje='Salida y pago simulado registrados. Total: '.dinero($total/100);
   }
  }else throw new RuntimeException('Acción no válida.');
  // Sincronizar el comprobante dentro de la misma transaccion.
  oniSincronizarTicket($pdo,(int)$id);
  $mensaje.=' Ticket actualizado.';
  q($pdo,'INSERT INTO bitacora(id_usuario,accion,modulo,descripcion) VALUES(?,?,?,?)',[$uid,$a,'Registros',$mensaje]);
  $pdo->commit();$_SESSION['flash_registros_operador']=$mensaje;header('Location: registros.php');exit;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$error=$ex instanceof PDOException?'No se pudo guardar la operación. Intenta nuevamente.':$ex->getMessage();if($ex instanceof PDOException)error_log($ex->getMessage());}
}
 $turno=asistenciaActual($pdo,$uid);
$ahora=$pdo->query('SELECT NOW()')->fetchColumn();
$habilitado=$turno && $turno['entrada_real'] && $ahora >= $turno['entrada_programada'] && $ahora < $turno['salida_programada'];
$inicio=$turno['entrada_real']??$ahora;
$flash=$_SESSION['flash_registros_operador']??'';unset($_SESSION['flash_registros_operador']);
$espacios=q($pdo,'SELECT * FROM espacios ORDER BY id_espacio')->fetchAll();
$vehiculos=q($pdo,"SELECT v.placa,c.tipo_cliente FROM vehiculos v JOIN clientes c ON c.id_cliente=v.id_cliente WHERE c.estado='Activo' ORDER BY v.placa")->fetchAll();
$registros=q($pdo,'SELECT r.*,v.placa,c.tipo_cliente,e.numero,GREATEST(0,TIMESTAMPDIFF(SECOND,r.entrada,NOW())) AS segundos FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo JOIN clientes c ON c.id_cliente=v.id_cliente JOIN espacios e ON e.id_espacio=r.id_espacio WHERE r.estado_registro=\'Activo\' OR (r.id_usuario_entrada=? AND r.entrada BETWEEN ? AND ?) OR (r.id_usuario_salida=? AND r.salida BETWEEN ? AND ?) ORDER BY r.id_registro DESC',[$uid,$inicio,$ahora,$uid,$inicio,$ahora])->fetchAll();
$stats=q($pdo,"SELECT COALESCE(SUM(estado_registro='Activo'),0) AS dentro,COALESCE(SUM(DATE(entrada)=CURDATE()),0) AS entradas,COALESCE(SUM(DATE(salida)=CURDATE() AND estado_registro='Finalizado'),0) AS salidas FROM registros")->fetch();
$libres=count(array_filter($espacios,fn($e)=>$e['estado']==='Disponible'));
?>
<!doctype html><html lang="es" data-bs-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ONI ESTACIONAMIENTO | Registros</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/css/dashboard.css"><link rel="stylesheet" href="../assets/css/registros.css"><link rel="stylesheet" href="../assets/css/operador.css">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body>
<?php require __DIR__.'/../includes/sidebar_operador.php';?><main class="main-content"><?php require __DIR__.'/../includes/header_operador.php';?><div class="dashboard-content">
<section class="welcome-section"><span class="section-tag">CONTROL VEHICULAR</span><h1>Entradas y salidas</h1><p>Gestiona la ocupación y los cobros durante tu turno.</p></section>
<?php if(!$habilitado):?><div class="alert alert-warning">Inicia tu asistencia y verifica el horario asignado para realizar operaciones.</div><?php endif;?><?php if($error):?><div class="alert alert-danger"><?=h($error)?></div><?php endif;?><?php if($flash):?><div class="alert alert-success"><?=h($flash)?></div><?php endif;?>
<div class="row g-3 mb-4"><?php foreach([['Vehículos dentro',$stats['dentro'],'car-front','blue'],['Espacios libres',$libres,'p-square','green'],['Entradas de hoy',$stats['entradas'],'box-arrow-in-right','purple'],['Salidas de hoy',$stats['salidas'],'box-arrow-right','yellow']] as [$label,$val,$icon,$color]):?><div class="col-6 col-xl-3"><div class="stat-card <?=$color?>"><i class="bi bi-<?=$icon?>"></i><p><?=h($label)?></p><h2><?=h($val)?></h2></div></div><?php endforeach;?></div>
<section class="panel mb-4"><div class="panel-heading"><h2>Mapa de ocupación</h2></div><div class="mapa-espacios row g-2"><?php foreach($espacios as $e):?><div class="col-6 col-sm-4 col-md-3 col-xl-2"><div class="espacio-registro border rounded p-3 text-center" data-estado="<?=h($e['estado'])?>"><i class="bi bi-<?=$e['estado']==='Ocupado'?'car-front':'p-square'?> fs-3"></i><div><?=h($e['numero'])?></div><small><?=h($e['estado'])?></small></div></div><?php endforeach;?></div></section>
<section class="panel"><div class="panel-heading d-flex flex-wrap justify-content-between align-items-center gap-2"><h2>Registros vehiculares</h2><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalEntrada" <?= $habilitado?'':'disabled' ?>><i class="bi bi-plus-lg"></i> Nueva entrada</button></div>
<div class="row g-2 mb-3"><div class="col-md-6"><input id="buscarRegistro" class="form-control" placeholder="Buscar folio o placa"></div><div class="col-md-3"><select id="filtroRegistro" class="form-select"><option value="">Todos los registros</option><option>Activo</option><option>Finalizado</option><option>Cancelado</option></select></div><div class="col-md-3"><select id="filtroPago" class="form-select"><option value="">Todos los pagos</option><option>Pendiente</option><option>Pagado</option><option>Cancelado</option></select></div></div>
<div class="table-responsive"><table class="table table-dark table-hover tabla-registros"><thead><tr><th>Folio / cliente</th><th>Placa</th><th>Espacio</th><th>Entrada / salida</th><th>Horas</th><th>Total</th><th>Pago</th><th>Registro</th><th>Acciones</th></tr></thead><tbody id="listaRegistros">
<?php foreach($registros as $r):?><tr data-estado="<?=h($r['estado_registro'])?>" data-pago="<?=h($r['estado_pago'])?>" data-busqueda="<?=h($r['folio'].' '.$r['placa'].' '.$r['tipo_cliente'])?>"><td><?=h($r['folio'])?><br><small><?=h($r['tipo_cliente'])?></small></td><td><?=h($r['placa'])?></td><td><?=h($r['numero'])?></td><td><?=h($r['entrada'])?><br><small><?=h($r['salida']??'Dentro')?></small></td><td><?=h($r['horas_cobradas'])?></td><td><?=dinero($r['total'])?></td><td><?=h($r['estado_pago'])?></td><td><?=h($r['estado_registro'])?></td><td><div class="d-flex gap-1"><button class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#modalDetalle" data-detalle="<?=h(json_encode($r+['nombre'=>'','rfc'=>''],JSON_INVALID_UTF8_SUBSTITUTE))?>" title="Ver detalle"><i class="bi bi-eye"></i></button><?php if($habilitado && $r['estado_registro']==='Activo'):?><?php foreach(($r['estado_pago']==='Pendiente'?['pagar'=>'cash','salida'=>'box-arrow-right']:['salida'=>'box-arrow-right']) as $a=>$i):?><button class="btn btn-sm btn-outline-<?=$a==='cancelar'?'danger':'success'?>" data-bs-toggle="modal" data-bs-target="#modalConfirmarRegistro" data-accion="<?=$a?>" data-id="<?=h($r['id_registro'])?>" data-folio="<?=h($r['folio'])?>" title="<?=h(ucfirst($a))?>"><i class="bi bi-<?=$i?>"></i></button><?php endforeach;?><?php endif;?></div></td></tr><?php endforeach;?><tr id="sinRegistros" <?=count($registros)?'hidden':''?>><td colspan="9" class="text-center">No hay registros.</td></tr></tbody></table></div></section><footer class="dashboard-footer">ONI ESTACIONAMIENTO © 2026 | Control vehicular</footer></div></main>
<div class="modal fade" id="modalEntrada" tabindex="-1" aria-labelledby="tituloEntrada" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><form method="post"><div class="modal-header"><h5 id="tituloEntrada" class="modal-title">Nueva entrada</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><?=token()?><input type="hidden" name="accion" value="entrada"><label for="placaEntrada" class="form-label">Placa registrada</label><input id="placaEntrada" name="placa" list="placasRegistradas" class="form-control mb-3" maxlength="15" required><datalist id="placasRegistradas"><?php foreach($vehiculos as $v):?><option value="<?=h($v['placa'])?>"><?=h($v['tipo_cliente'])?></option><?php endforeach;?></datalist><label for="horasEntrada" class="form-label">Horas contratadas</label><input id="horasEntrada" name="horas" type="number" min="1" max="8760" value="1" required class="form-control"><p class="small mt-3">El servidor asignará un espacio disponible y aplicará la tarifa mínima y el descuento correspondiente. Solicita al administrador el registro de vehículos nuevos.</p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Registrar entrada</button></div></form></div></div></div>
<div class="modal fade" id="modalConfirmarRegistro" tabindex="-1" aria-labelledby="tituloConfirmarRegistro" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><form method="post"><div class="modal-header"><h5 class="modal-title" id="tituloConfirmarRegistro">Confirmar operación</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><?=token()?><input type="hidden" name="accion" id="accionConfirmarRegistro"><input type="hidden" name="id" id="idConfirmarRegistro"><p id="mensajeConfirmarRegistro"></p><p class="small">Los pagos son simulados. Al confirmar la salida se calcula y liquida el saldo pendiente, incluyendo excedentes, y se libera el espacio.</p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Volver</button><button class="btn btn-primary" id="botonConfirmarRegistro" disabled>Confirmar</button></div></form></div></div></div>
<div class="modal fade" id="modalDetalle" tabindex="-1" aria-labelledby="tituloDetalle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><div class="modal-header"><h5 class="modal-title" id="tituloDetalle">Detalle del registro</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><dl id="detalleRegistro" class="row"></dl></div></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="../assets/js/dashboard.js"></script><script src="../assets/js/registros.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
