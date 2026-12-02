<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../config/database.php';
verificarRol('Administrador');
$_SESSION['csrf_turnos'] ??= bin2hex(random_bytes(32));
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function campo($k){return is_string($_POST[$k]??null)?trim($_POST[$k]):'';}
function consulta($pdo,$sql,$args=[]){$q=$pdo->prepare($sql);$q->execute($args);return $q;}
function token(){return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_turnos']).'">';}
function segundos($s){$p=explode(':',$s);return (int)$p[0]*3600+(int)$p[1]*60+(int)($p[2]??0);}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!hash_equals($_SESSION['csrf_turnos'],campo('csrf_token')))throw new RuntimeException('Solicitud no válida.');
  $a=campo('accion');$id=filter_var(campo('id'),FILTER_VALIDATE_INT);
  if(!in_array($a,['crear','editar','estado','eliminar'],true))throw new RuntimeException('Acción no válida.');
  $pdo->beginTransaction();
  if($a!=='crear'){
   $t=consulta($pdo,'SELECT * FROM turnos WHERE id_turno=? FOR UPDATE',[$id])->fetch();
   if(!$t)throw new RuntimeException('Turno no encontrado.');
   $asignados=(int)consulta($pdo,'SELECT COUNT(*) FROM asignaciones_turno WHERE id_turno=?',[$id])->fetchColumn();
   if(in_array($a,['editar','eliminar'],true)&&$asignados)throw new RuntimeException('El turno tiene asignaciones. Conserva su historial y crea otro turno.');
  }
  if($a==='eliminar')consulta($pdo,'DELETE FROM turnos WHERE id_turno=?',[$id]);
  elseif($a==='estado'){
   if($t['estado']==='Activo' && consulta($pdo,"SELECT COUNT(*) FROM asignaciones_turno WHERE id_turno=? AND estado='Activa' AND (fecha_fin IS NULL OR fecha_fin>=CURDATE())",[$id])->fetchColumn())throw new RuntimeException('Finaliza primero las asignaciones vigentes o futuras.');
   consulta($pdo,'UPDATE turnos SET estado=? WHERE id_turno=?',[$t['estado']==='Activo'?'Inactivo':'Activo',$id]);
  }else{
   $nombre=campo('nombre');$entrada=campo('hora_entrada');$salida=campo('hora_salida');
   $tol=filter_var(campo('tolerancia_minutos'),FILTER_VALIDATE_INT);$falta=filter_var(campo('limite_falta_minutos'),FILTER_VALIDATE_INT);
   $pat='/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D';
   if($nombre===''||mb_strlen($nombre)>50||!preg_match($pat,$entrada)||!preg_match($pat,$salida))throw new RuntimeException('Revisa el nombre y los horarios.');
   $dur=(segundos($salida)-segundos($entrada)+86400)%86400;
   if(!$dur||$tol===false||$falta===false||$tol<0||$falta<=$tol||$falta*60>=$dur)throw new RuntimeException('La duración debe ser positiva y el límite de falta debe superar la tolerancia y ser menor que el turno.');
   $args=[$nombre,$entrada,$salida,$tol,$falta];
   if($a==='crear')consulta($pdo,'INSERT INTO turnos(nombre,hora_entrada,hora_salida,tolerancia_minutos,limite_falta_minutos) VALUES(?,?,?,?,?)',$args);
   else { $args[]=$id;consulta($pdo,'UPDATE turnos SET nombre=?,hora_entrada=?,hora_salida=?,tolerancia_minutos=?,limite_falta_minutos=? WHERE id_turno=?',$args); }
  }
  $pdo->commit();header('Location: turnos.php?ok=1');exit;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e instanceof PDOException?'No se pudo guardar. Revisa nombres duplicados o relaciones existentes.':($e instanceof RuntimeException?$e->getMessage():'Error al procesar la solicitud.');}
}
$turnos=$pdo->query('SELECT t.*, (SELECT COUNT(*) FROM asignaciones_turno a WHERE a.id_turno=t.id_turno) AS asignaciones FROM turnos t ORDER BY hora_entrada')->fetchAll();
$activos=count(array_filter($turnos,fn($t)=>$t['estado']==='Activo'));
$nocturnos=count(array_filter($turnos,fn($t)=>$t['hora_salida']<$t['hora_entrada']));
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ONI ESTACIONAMIENTO | Turnos</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/css/dashboard.css"><link rel="stylesheet" href="../assets/css/turnos.css">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body>
<?php require __DIR__.'/../includes/sidebar.php';?><main class="main-content"><?php require __DIR__.'/../includes/header.php';?><div class="dashboard-content">
<div class="welcome-section"><div class="section-tag">CONTROL DE HORARIOS</div><h1>Gestión de turnos</h1><p>Configura horarios, tolerancias y límites de asistencia.</p></div>
<?php if($error):?><div class="alert alert-danger"><?=h($error)?></div><?php elseif(isset($_GET['ok'])):?><div class="alert alert-success">Cambio guardado correctamente.</div><?php endif;?>
<div class="row g-3 mb-4"><?php foreach(['Total'=>count($turnos),'Activos'=>$activos,'Inactivos'=>count($turnos)-$activos,'Cruzan medianoche'=>$nocturnos] as $label=>$n):?><div class="col-md-3"><div class="stat-card blue"><i class="bi bi-clock stat-icon"></i><span><?=h($label)?></span><h2><?=$n?></h2></div></div><?php endforeach;?></div>
<section class="panel"><div class="panel-heading"><h5>Turnos registrados</h5><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTurno">+ Nuevo turno</button></div>
<div class="row g-2 mb-3"><div class="col-md-8"><input class="form-control" id="buscarTurno" placeholder="Buscar turno..." aria-label="Buscar turno"></div><div class="col-md-4"><select class="form-select" id="filtroEstado" aria-label="Estado"><option value="">Todos los estados</option><option>Activo</option><option>Inactivo</option></select></div></div>
<div class="table-responsive"><table class="table table-dark table-hover align-middle tabla-turnos"><thead><tr><th>Turno</th><th>Horario</th><th>Duración</th><th>Tolerancia</th><th>Límite de falta</th><th>Asignaciones</th><th>Estado</th><th>Acciones</th></tr></thead><tbody id="listaTurnos">
<?php foreach($turnos as $t):$dur=(segundos($t['hora_salida'])-segundos($t['hora_entrada'])+86400)%86400;?><tr data-estado="<?=h($t['estado'])?>"><td><?=h($t['nombre'])?></td><td><?=h($t['hora_entrada'])?> — <?=h($t['hora_salida'])?><?php if($t['hora_salida']<$t['hora_entrada']):?><small class="d-block">Salida al día siguiente</small><?php endif;?></td><td><?=intdiv($dur,3600)?> h <?=intdiv($dur%3600,60)?> min</td><td><?=h($t['tolerancia_minutos'])?> min</td><td><?=h($t['limite_falta_minutos'])?> min</td><td><?=h($t['asignaciones'])?></td><td><span class="badge <?=$t['estado']==='Activo'?'text-bg-success':'text-bg-secondary'?>"><?=h($t['estado'])?></span></td><td><div class="d-flex gap-1"><button class="btn btn-outline-info btn-sm" title="Editar" data-bs-toggle="modal" data-bs-target="#modalTurno" data-id="<?=h($t['id_turno'])?>" data-nombre="<?=h($t['nombre'])?>" data-entrada="<?=h($t['hora_entrada'])?>" data-salida="<?=h($t['hora_salida'])?>" data-tolerancia="<?=h($t['tolerancia_minutos'])?>" data-falta="<?=h($t['limite_falta_minutos'])?>" <?=$t['asignaciones']?'disabled':''?>><i class="bi bi-pencil"></i></button><?php foreach(['estado'=>'arrow-repeat','eliminar'=>'trash'] as $a=>$icon):?><button class="btn btn-sm <?=$a==='estado'?'btn-outline-warning':'btn-outline-danger'?>" title="<?=h($a)?>" data-bs-toggle="modal" data-bs-target="#modalConfirmarTurno" data-id="<?=h($t['id_turno'])?>" data-accion="<?=$a?>" data-nombre="<?=h($t['nombre'])?>" data-estado="<?=h($t['estado'])?>" <?=$a==='eliminar'&&$t['asignaciones']?'disabled':''?>><i class="bi bi-<?=$icon?>"></i></button><?php endforeach;?></div></td></tr><?php endforeach;?>
<tr id="sinTurnos" <?=count($turnos)?'hidden':''?>><td colspan="8" class="text-center">No hay resultados.</td></tr></tbody></table></div></section>
<section class="panel mt-3"><div class="panel-heading"><h5>Reglas de asistencia</h5></div><p>Hasta la tolerancia inclusive: asistencia. Después de la tolerancia y antes del límite: retardo. Desde el límite: falta. Los turnos que cruzan medianoche terminan al día siguiente.</p></section><footer class="dashboard-footer">ONI ESTACIONAMIENTO | Gestión de turnos</footer></div></main>
<div class="modal fade" id="modalTurno" tabindex="-1" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><form method="post"><?=token()?><input type="hidden" name="accion" id="accionTurno" value="crear"><input type="hidden" name="id" id="idTurno"><div class="modal-header"><h5 class="modal-title" id="tituloTurno">Nuevo turno</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><label class="form-label" for="nombreTurno">Nombre</label><input class="form-control mb-3" name="nombre" id="nombreTurno" maxlength="50" required><div class="row g-2 mb-3"><div class="col"><label class="form-label" for="entradaTurno">Entrada</label><input type="time" step="1" class="form-control" name="hora_entrada" id="entradaTurno" value="06:00:00" required></div><div class="col"><label class="form-label" for="salidaTurno">Salida</label><input type="time" step="1" class="form-control" name="hora_salida" id="salidaTurno" value="14:00:00" required></div></div><p id="duracionTurno" class="text-info"></p><label class="form-label" for="toleranciaTurno">Tolerancia (minutos)</label><input type="number" min="0" max="1439" class="form-control mb-3" name="tolerancia_minutos" id="toleranciaTurno" value="10" required><label class="form-label" for="faltaTurno">Límite de falta (minutos)</label><input type="number" min="1" max="1439" class="form-control" name="limite_falta_minutos" id="faltaTurno" value="60" required></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar turno</button></div></form></div></div></div>
<div class="modal fade" id="modalConfirmarTurno" tabindex="-1" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><form method="post"><?=token()?><input type="hidden" name="accion" id="accionConfirmarTurno"><input type="hidden" name="id" id="idConfirmarTurno"><div class="modal-header"><h5 id="tituloConfirmarTurno">Confirmar operación</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body" id="mensajeConfirmarTurno"></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-danger" id="botonConfirmarTurno" disabled>Confirmar</button></div></form></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="../assets/js/dashboard.js"></script><script src="../assets/js/turnos.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
