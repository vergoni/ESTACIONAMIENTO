<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../config/database.php';
verificarRol('Administrador');
$_SESSION['csrf_clientes'] ??= bin2hex(random_bytes(32));
function h($v){return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');}
function campo($k){return is_string($_POST[$k]??null)?trim($_POST[$k]):'';}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try {
  if(!hash_equals($_SESSION['csrf_clientes'],campo('csrf_token'))) throw new RuntimeException('Solicitud no valida.');
  $accion=campo('accion'); $id=filter_var(campo('id_cliente'),FILTER_VALIDATE_INT);
  $pdo->beginTransaction();
  if($accion!=='crear'){
   if(!$id || $id<1) throw new RuntimeException('Cliente no valido.');
   $q=$pdo->prepare('SELECT * FROM clientes WHERE id_cliente=? FOR UPDATE');$q->execute([$id]);$cliente=$q->fetch();
   if(!$cliente) throw new RuntimeException('Cliente no encontrado.');
  }
  if(in_array($accion,['crear','editar'],true)){
   $tipo=campo('tipo_cliente');$nombre=campo('nombre');$rfc=strtoupper(campo('rfc'));
   if(!in_array($tipo,['Anonimo','Pensionado'],true)) throw new RuntimeException('Tipo no valido.');
   if($tipo==='Anonimo'){$nombre='';$rfc='';}
   if($tipo==='Pensionado' && ($nombre==='' || !preg_match('/^[A-ZÑ&]{3,4}[0-9]{6}[A-Z0-9]{3}$/uD',$rfc))) throw new RuntimeException('Introduce nombre y RFC con formato valido.');
   if(mb_strlen($nombre)>100) throw new RuntimeException('Nombre demasiado largo.');
   if($accion==='crear'){
    $q=$pdo->prepare('INSERT INTO clientes(tipo_cliente,nombre,rfc,codigo_qr) VALUES(?,?,?,?)');$q->execute([$tipo,$nombre?:null,$rfc?:null,bin2hex(random_bytes(24))]);$id=$pdo->lastInsertId();
   }else{
    if($tipo!==$cliente['tipo_cliente']){
     $q=$pdo->prepare('SELECT COUNT(*) FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo WHERE v.id_cliente=?');$q->execute([$id]);if($q->fetchColumn()) throw new RuntimeException('No se puede cambiar el tipo de un cliente con historial.');
    }
    $q=$pdo->prepare('UPDATE clientes SET tipo_cliente=?,nombre=?,rfc=? WHERE id_cliente=?');$q->execute([$tipo,$nombre?:null,$rfc?:null,$id]);
   }
  }
  if(in_array($accion,['crear','vehiculo'],true)){
   $placa=strtoupper(campo('placa'));$tipoV=filter_var(campo('id_tipo'),FILTER_VALIDATE_INT);
   if(!preg_match('/^[A-Z0-9-]{1,15}$/D',$placa)||!$tipoV) throw new RuntimeException('Placa o tipo de vehiculo no valido.');
   $marca=campo('marca');$modelo=campo('modelo');$color=campo('color');
   if(mb_strlen($marca)>50||mb_strlen($modelo)>50||mb_strlen($color)>30) throw new RuntimeException('Datos del vehiculo demasiado largos.');
   $q=$pdo->prepare('INSERT INTO vehiculos(id_cliente,id_tipo,placa,marca,modelo,color) VALUES(?,?,?,?,?,?)');$q->execute([$id,$tipoV,$placa,$marca?:null,$modelo?:null,$color?:null]);
   }elseif($accion==='cuenta'){
   $usuario=campo('usuario');$clave=$_POST['contrasena']??'';
   if(!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/D',$usuario)) throw new RuntimeException('Usuario: 3 a 50 caracteres, letras, numeros, punto, guion o guion bajo.');
   if(!is_string($clave)||strlen($clave)>72||($clave!==''&&strlen($clave)<8)||(!$cliente['id_usuario']&&$clave==='')) throw new RuntimeException('La contrasena debe tener entre 8 y 72 bytes.');
   $q=$pdo->prepare("SELECT id_rol FROM roles WHERE nombre='Cliente'");$q->execute();$rol=$q->fetchColumn();if(!$rol) throw new RuntimeException('No existe el rol Cliente.');
   $nombre=$cliente['nombre']?:'Cliente #'.$id;
   if($cliente['id_usuario']){
    $q=$pdo->prepare('SELECT id_usuario FROM usuarios WHERE id_usuario=? AND id_rol=? FOR UPDATE');$q->execute([$cliente['id_usuario'],$rol]);if(!$q->fetchColumn()) throw new RuntimeException('Cuenta asociada no valida.');
    $q=$pdo->prepare('UPDATE usuarios SET usuario=?,nombre=?,estado=? WHERE id_usuario=?');$q->execute([$usuario,$nombre,$cliente['estado'],$cliente['id_usuario']]);
    if($clave!==''){$q=$pdo->prepare('UPDATE usuarios SET contrasena=? WHERE id_usuario=?');$q->execute([password_hash($clave,PASSWORD_DEFAULT),$cliente['id_usuario']]);}
   }else{
    $q=$pdo->prepare('INSERT INTO usuarios(id_rol,nombre,usuario,contrasena,estado) VALUES(?,?,?,?,?)');$q->execute([$rol,$nombre,$usuario,password_hash($clave,PASSWORD_DEFAULT),$cliente['estado']]);$uid=$pdo->lastInsertId();
    $q=$pdo->prepare('UPDATE clientes SET id_usuario=? WHERE id_cliente=?');$q->execute([$uid,$id]);
   }
  }elseif($accion==='estado'){
   $q=$pdo->prepare('UPDATE clientes SET estado=? WHERE id_cliente=?');$nuevo=$cliente['estado']==='Activo'?'Inactivo':'Activo';$q->execute([$nuevo,$id]);if($cliente['id_usuario']){$q=$pdo->prepare("UPDATE usuarios SET estado=? WHERE id_usuario=? AND id_rol=(SELECT id_rol FROM roles WHERE nombre='Cliente')");$q->execute([$nuevo,$cliente['id_usuario']]);}
  }elseif($accion==='eliminar'){
   if($cliente['id_usuario']!==null) throw new RuntimeException('El cliente tiene una cuenta asociada.');
   $q=$pdo->prepare('SELECT COUNT(*) FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo WHERE v.id_cliente=?');$q->execute([$id]);if($q->fetchColumn()) throw new RuntimeException('No se puede eliminar un cliente con historial.');
   $q=$pdo->prepare('DELETE FROM vehiculos WHERE id_cliente=?');$q->execute([$id]);$q=$pdo->prepare('DELETE FROM clientes WHERE id_cliente=?');$q->execute([$id]);
  }elseif(!in_array($accion,['crear','editar'],true)) throw new RuntimeException('Accion no valida.');
  $q=$pdo->prepare('INSERT INTO bitacora(id_usuario,accion,modulo,descripcion) VALUES(?,?,?,?)');$q->execute([$_SESSION['id_usuario'],$accion,'Clientes','Cliente #'.$id]);$pdo->commit();header('Location: clientes.php?ok=1');exit;
 }catch(PDOException $e){if($pdo->inTransaction())$pdo->rollBack();$error=($e->errorInfo[1]??0)==1062?'RFC, placa o usuario ya registrados.':'No se pudo guardar la operacion.';}
 catch(RuntimeException $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
$clientes=$pdo->query('SELECT c.*,u.usuario AS acceso FROM clientes c LEFT JOIN usuarios u ON u.id_usuario=c.id_usuario ORDER BY c.id_cliente DESC')->fetchAll();
$tipos=$pdo->query('SELECT * FROM tipos_vehiculo ORDER BY nombre')->fetchAll();
$vehiculos=[];foreach($pdo->query('SELECT v.*,t.nombre AS tipo FROM vehiculos v JOIN tipos_vehiculo t ON t.id_tipo=v.id_tipo ORDER BY placa') as $v)$vehiculos[$v['id_cliente']][]=$v;
function token(){return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_clientes']).'">';}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ONI ESTACIONAMIENTO | Clientes</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/css/dashboard.css"><link rel="stylesheet" href="../assets/css/clientes.css"><style>#listaClientes .btn{flex-shrink:0}#listaClientes .btn-outline-success{color:#4ade80;border-color:#4ade80;background:transparent;box-shadow:none}#listaClientes .btn-outline-success:hover,#listaClientes .btn-outline-success:focus-visible{background:rgba(74,222,128,.12);color:#4ade80;box-shadow:none}</style>
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body>
<?php require __DIR__.'/../includes/sidebar.php'; ?><main class="main-content"><?php require __DIR__.'/../includes/header.php'; ?><div class="dashboard-content">
<?php if($error):?><div class="alert alert-danger"><?=h($error)?></div><?php endif; if(isset($_GET['ok'])):?><div class="alert alert-success">Operacion completada correctamente.</div><?php endif;?>
<div class="welcome-section"><div class="section-tag">CONTROL DE CLIENTES</div><h1>Gestion de clientes</h1><p>Administra clientes y vehiculos.</p></div>
<div class="row g-3 mb-4"><?php foreach(['Total'=>count($clientes),'Pensionados'=>count(array_filter($clientes,fn($c)=>$c['tipo_cliente']==='Pensionado')),'Anonimos'=>count(array_filter($clientes,fn($c)=>$c['tipo_cliente']==='Anonimo')),'Activos'=>count(array_filter($clientes,fn($c)=>$c['estado']==='Activo'))] as $label=>$n):?><div class="col-md-3"><div class="stat-card blue"><i class="bi bi-people stat-icon"></i><span><?=h($label)?></span><h2><?=$n?></h2></div></div><?php endforeach;?></div>
<section class="panel"><div class="panel-heading"><h5>Clientes registrados</h5><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCliente">+ Nuevo cliente</button></div>
<div class="row g-2 mb-3"><div class="col-md-6"><input id="buscarCliente" class="form-control" placeholder="Buscar nombre, RFC o placa"></div><div class="col-md-3"><select id="filtroTipo" class="form-select"><option value="">Todos los tipos</option><option>Anonimo</option><option>Pensionado</option></select></div><div class="col-md-3"><select id="filtroEstado" class="form-select"><option value="">Todos los estados</option><option>Activo</option><option>Inactivo</option></select></div></div>
<div class="table-responsive"><table class="table table-dark table-hover align-middle"><thead><tr><th>Cliente</th><th>RFC</th><th>Vehiculos</th><th>Estado</th><th>Cuenta</th><th>Acciones</th></tr></thead><tbody id="listaClientes">
<?php foreach($clientes as $c):$vs=$vehiculos[$c['id_cliente']]??[];?><tr data-tipo="<?=h($c['tipo_cliente'])?>" data-estado="<?=h($c['estado'])?>"><td><?=h($c['nombre']??'Anonimo')?> <small>#<?=h($c['id_cliente'])?> / <?=h($c['tipo_cliente'])?></small></td><td><?=h($c['rfc']??'—')?></td><td><?php foreach($vs as $v):?><div><?=h($v['placa'])?> · <?=h($v['tipo'])?> <small><?=h(trim(($v['marca']??'').' '.($v['modelo']??'').' '.($v['color']??'')))?></small></div><?php endforeach;?></td><td><?=h($c['estado'])?></td><td><?=h($c['acceso']??'Sin cuenta')?></td><td><div class="d-flex flex-wrap gap-1">
<button class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#modalCliente" data-id="<?=h($c['id_cliente'])?>" data-tipo="<?=h($c['tipo_cliente'])?>" data-nombre="<?=h($c['nombre'])?>" data-rfc="<?=h($c['rfc'])?>" title="Editar"><i class="bi bi-pencil"></i></button>
<button class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#modalVehiculo" data-id="<?=h($c['id_cliente'])?>" title="Agregar vehiculo"><i class="bi bi-car-front"></i></button>
<button class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#modalQR" data-codigo="<?=h($c['codigo_qr'])?>" title="Identificador QR"><i class="bi bi-qr-code"></i></button>
<button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#cuentaCliente<?=$c['id_cliente']?>" title="Gestionar cuenta" aria-label="Gestionar cuenta"><i class="bi bi-person-lock" aria-hidden="true"></i></button>
<?php foreach(['estado'=>'arrow-repeat','eliminar'=>'trash'] as $a=>$icon):?><button class="btn btn-sm <?= $a==='eliminar'?'btn-outline-danger':'btn-outline-warning'?>" data-bs-toggle="modal" data-bs-target="#modalConfirmar" data-id="<?=h($c['id_cliente'])?>" data-accion="<?=$a?>" data-estado="<?=h($c['estado'])?>" title="<?=$a?>"><i class="bi bi-<?=$icon?>"></i></button><?php endforeach;?></div></td></tr><?php endforeach;?></tbody></table><p id="sinClientes" hidden>No hay resultados.</p></div></section><footer class="dashboard-footer">ONI ESTACIONAMIENTO | Gestion de clientes</footer></div></main>
<?php function camposVehiculo($tipos){?><div class="row g-2"><div class="col-md-6"><label class="form-label">Placa<input class="form-control" name="placa" maxlength="15" required></label></div><div class="col-md-6"><label class="form-label">Tipo<select class="form-select" name="id_tipo" required><?php foreach($tipos as $t):?><option value="<?=h($t['id_tipo'])?>"><?=h($t['nombre'])?></option><?php endforeach;?></select></label></div><?php foreach(['marca'=>50,'modelo'=>50,'color'=>30] as $k=>$max):?><div class="col-md-4"><label class="form-label"><?=ucfirst($k)?><input class="form-control" name="<?=$k?>" maxlength="<?=$max?>"></label></div><?php endforeach;?></div><?php } ?>
<div class="modal fade" id="modalCliente" tabindex="-1" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content modal-oni"><form method="post"><?=token()?><input type="hidden" name="accion" id="accionCliente" value="crear"><input type="hidden" name="id_cliente" id="idCliente"><div class="modal-header"><h5 id="tituloCliente">Nuevo cliente</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><label class="form-label">Tipo de cliente</label><select class="form-select mb-3" name="tipo_cliente" id="tipoCliente"><option>Anonimo</option><option>Pensionado</option></select><div id="datosPensionado"><label class="form-label">Nombre</label><input class="form-control mb-2" name="nombre" id="nombreCliente" maxlength="100"><label class="form-label">RFC</label><input class="form-control mb-3" name="rfc" id="rfcCliente" maxlength="13"></div><fieldset id="vehiculoInicial"><legend class="fs-6">Vehiculo inicial</legend><?php camposVehiculo($tipos);?></fieldset></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar</button></div></form></div></div></div>
<div class="modal fade" id="modalVehiculo" tabindex="-1" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><form method="post"><?=token()?><input type="hidden" name="accion" value="vehiculo"><input type="hidden" name="id_cliente" id="idVehiculoCliente"><div class="modal-header"><h5>Agregar vehiculo</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><?php camposVehiculo($tipos);?></div><div class="modal-footer"><button class="btn btn-primary">Guardar vehiculo</button></div></form></div></div></div>
<div class="modal fade" id="modalQR" tabindex="-1" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><div class="modal-header"><h5>Identificador personal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><p>Codigo personal para validar la credencial del cliente.</p><input class="form-control" id="codigoCliente" readonly></div></div></div></div>
<div class="modal fade" id="modalConfirmar" tabindex="-1" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><form method="post"><?=token()?><input type="hidden" name="accion" id="accionConfirmar"><input type="hidden" name="id_cliente" id="idConfirmar"><div class="modal-header"><h5>Confirmar operacion</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="mensajeConfirmar"></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-danger" id="botonConfirmar">Confirmar</button></div></form></div></div></div>
<?php foreach($clientes as $c):?><div class="modal fade" id="cuentaCliente<?=$c['id_cliente']?>" tabindex="-1" data-bs-theme="dark"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><form method="post"><?=token()?><input type="hidden" name="accion" value="cuenta"><input type="hidden" name="id_cliente" value="<?=h($c['id_cliente'])?>"><div class="modal-header"><h5>Cuenta del cliente #<?=h($c['id_cliente'])?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><label class="form-label">Usuario</label><input class="form-control mb-3" name="usuario" value="<?=h($c['acceso']??'')?>" required minlength="3" maxlength="50" pattern="[a-zA-Z0-9_.\-]+" autocomplete="off"><label class="form-label">Contrasena nueva</label><input class="form-control" type="password" name="contrasena" minlength="8" maxlength="72" autocomplete="new-password" <?=$c['id_usuario']?'':'required'?>> <small class="text-secondary"><?=$c['id_usuario']?'Deja vacio para conservar la contrasena.':'Minimo 8 caracteres.'?></small></div><div class="modal-footer"><button type="submit" class="btn btn-success">Guardar cuenta</button></div></form></div></div></div><?php endforeach;?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="../assets/js/dashboard.js"></script><script src="../assets/js/clientes.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
