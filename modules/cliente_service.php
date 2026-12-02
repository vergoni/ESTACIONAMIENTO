<?php
declare(strict_types=1);
require_once __DIR__.'/../modules/ticket_service.php';

function cliQuery(PDO $pdo,string $sql,array $args=[]): PDOStatement {
    $s=$pdo->prepare($sql); $s->execute($args); return $s;
}
function cliIdentidad(PDO $pdo,bool $lock=false): array {
    if(session_status()!==PHP_SESSION_ACTIVE || ($_SESSION['rol']??'')!=='Cliente') throw new RuntimeException('Acceso no autorizado.');
    $c=cliQuery($pdo,"SELECT c.* FROM clientes c JOIN usuarios u ON u.id_usuario=c.id_usuario JOIN roles ro ON ro.id_rol=u.id_rol WHERE c.id_usuario=? AND c.estado='Activo' AND u.estado='Activo' AND ro.nombre='Cliente'".($lock?' FOR UPDATE':''),[(int)($_SESSION['id_usuario']??0)])->fetch(PDO::FETCH_ASSOC);
    if(!$c) throw new RuntimeException('Cuenta de cliente no vinculada o inactiva.');
    return $c;
}
function cliValidarQr(array $c,string $codigo): bool {
    return preg_match('/\A[a-f0-9]{48}\z/', $codigo)===1 && hash_equals((string)$c['codigo_qr'],$codigo);
}
function cliVehiculos(PDO $pdo): array {
    $c=cliIdentidad($pdo);
    return cliQuery($pdo,'SELECT v.*,t.nombre AS tipo FROM vehiculos v JOIN tipos_vehiculo t ON t.id_tipo=v.id_tipo WHERE v.id_cliente=? ORDER BY v.placa',[$c['id_cliente']])->fetchAll(PDO::FETCH_ASSOC);
}
function cliRegistros(PDO $pdo): array {
    $c=cliIdentidad($pdo);
    return cliQuery($pdo,'SELECT r.*,v.placa,e.numero,GREATEST(0,TIMESTAMPDIFF(SECOND,r.entrada,COALESCE(r.salida,NOW()))) AS segundos FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo JOIN espacios e ON e.id_espacio=r.id_espacio WHERE v.id_cliente=? ORDER BY r.id_registro DESC',[$c['id_cliente']])->fetchAll(PDO::FETCH_ASSOC);
}
function cliPagos(PDO $pdo): array {
    $c=cliIdentidad($pdo);
    return cliQuery($pdo,'SELECT p.*,r.folio,v.placa FROM pagos p JOIN registros r ON r.id_registro=p.id_registro JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo WHERE v.id_cliente=? ORDER BY p.id_pago DESC',[$c['id_cliente']])->fetchAll(PDO::FETCH_ASSOC);
}
function cliTickets(PDO $pdo): array {
    $c=cliIdentidad($pdo);
    return cliQuery($pdo,'SELECT t.*,r.folio,r.total,r.entrada,r.salida,r.estado_pago,v.placa,e.numero FROM tickets t JOIN registros r ON r.id_registro=t.id_registro JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo JOIN espacios e ON e.id_espacio=r.id_espacio WHERE v.id_cliente=? ORDER BY t.id_ticket DESC',[$c['id_cliente']])->fetchAll(PDO::FETCH_ASSOC);
}
function cliCentavos($v): int {return (int)round((float)$v*100);}
function cliImporte(int $v): string {if($v<0||$v>9999999999)throw new RuntimeException('Importe fuera de limite.');return number_format($v/100,2,'.','');}
function cliCsrf(): string {return $_SESSION['csrf_cliente']??=bin2hex(random_bytes(32));}
function cliComprobarCsrf(string $token): void {if(!hash_equals(cliCsrf(),$token))throw new RuntimeException('Solicitud no valida.');}
/** Acciones POST. El QR personal se exige al iniciar estacionamiento. */
function cliOperacion(PDO $pdo,string $accion,int $id,string $csrf,int $horas=1,string $codigo=''): int {
    cliComprobarCsrf($csrf);
    $pdo->beginTransaction();
    try {
        $c=cliIdentidad($pdo,true); $uid=(int)$c['id_usuario'];
        if($accion==='entrada') {
            if(!cliValidarQr($c,$codigo))throw new RuntimeException('Credencial incorrecta.');
            if($horas<1||$horas>8760)throw new RuntimeException('Horas invalidas.');
            $v=cliQuery($pdo,'SELECT id_vehiculo FROM vehiculos WHERE id_vehiculo=? AND id_cliente=? FOR UPDATE',[$id,$c['id_cliente']])->fetch();
            if(!$v)throw new RuntimeException('Vehiculo no disponible.');
            if(cliQuery($pdo,"SELECT id_registro FROM registros WHERE id_vehiculo=? AND estado_registro='Activo' FOR UPDATE",[$id])->fetch())throw new RuntimeException('El vehiculo ya esta dentro.');
            $e=cliQuery($pdo,"SELECT e.id_espacio,t.id_tarifa,t.horas_minimas,t.precio_hora FROM espacios e JOIN tarifas t ON t.id_espacio=e.id_espacio AND t.estado='Activa' WHERE e.estado='Disponible' ORDER BY e.id_espacio,t.id_tarifa LIMIT 1 FOR UPDATE")->fetch();
            if(!$e)throw new RuntimeException('No hay espacios disponibles con tarifa activa.');
            $horas=max($horas,(int)$e['horas_minimas']);
            $d=cliQuery($pdo,"SELECT id_descuento,porcentaje FROM descuentos WHERE tipo_cliente=? AND estado='Activo' AND horas_desde<=? AND (horas_hasta IS NULL OR horas_hasta>=?) ORDER BY horas_desde DESC,id_descuento LIMIT 1",[$c['tipo_cliente'],$horas,$horas])->fetch();
            $pct=$d['porcentaje']??0; $sub=$horas*cliCentavos($e['precio_hora']); $reb=(int)round($sub*(float)$pct/100);
            $folio='ONI-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(6)));
            cliQuery($pdo,'INSERT INTO registros(folio,id_vehiculo,id_espacio,id_tarifa,id_descuento,id_usuario_entrada,entrada,horas_contratadas,horas_cobradas,horas_minimas,precio_hora,porcentaje_descuento,subtotal,descuento,total) VALUES(?,?,?,?,?,?,NOW(),?,?,?,?,?,?,?,?)',[$folio,$id,$e['id_espacio'],$e['id_tarifa'],$d['id_descuento']??null,$uid,$horas,$horas,$e['horas_minimas'],$e['precio_hora'],$pct,cliImporte($sub),cliImporte($reb),cliImporte($sub-$reb)]);
            $id=(int)$pdo->lastInsertId();
            cliQuery($pdo,"UPDATE espacios SET estado='Ocupado' WHERE id_espacio=?",[$e['id_espacio']]);
        } elseif(in_array($accion,['pagar','salida'],true)) {
            $r=cliQuery($pdo,"SELECT r.*,GREATEST(0,TIMESTAMPDIFF(SECOND,r.entrada,NOW())) AS segundos FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo WHERE r.id_registro=? AND v.id_cliente=? AND r.estado_registro='Activo' FOR UPDATE",[$id,$c['id_cliente']])->fetch();
            if(!$r)throw new RuntimeException('Registro no disponible.');
            $base=cliCentavos($r['subtotal'])-cliCentavos($r['descuento']);
            $pagado=cliCentavos(cliQuery($pdo,"SELECT COALESCE(SUM(monto),0) FROM pagos WHERE id_registro=? AND estado='Pagado'",[$id])->fetchColumn());
            $saldo=max(0,$base-$pagado);
            if($accion==='pagar'&&$r['estado_pago']==='Pagado')throw new RuntimeException('Pago ya realizado.');
            if($r['estado_pago']!=='Pagado'||$saldo>0)cliQuery($pdo,"INSERT INTO pagos(id_registro,id_usuario,concepto,monto,estado) VALUES(?,?,'Estacionamiento',?,'Pagado')",[$id,$uid,cliImporte($saldo)]);
            if($accion==='pagar')cliQuery($pdo,"UPDATE registros SET estado_pago='Pagado' WHERE id_registro=?",[$id]);
            else {
                $h=max((int)$r['horas_contratadas'],(int)ceil($r['segundos']/3600));
                $extra=($h-(int)$r['horas_contratadas'])*cliCentavos($r['precio_hora']);$total=$base+$extra;
                $saldoExtra=max(0,$total-max($base,$pagado));
                if($saldoExtra>0)cliQuery($pdo,"INSERT INTO pagos(id_registro,id_usuario,concepto,monto,estado) VALUES(?,?,'Excedente',?,'Pagado')",[$id,$uid,cliImporte($saldoExtra)]);
                cliQuery($pdo,"UPDATE registros SET salida=NOW(),id_usuario_salida=?,horas_cobradas=?,excedente=?,total=?,estado_pago='Pagado',estado_registro='Finalizado' WHERE id_registro=?",[$uid,$h,cliImporte($extra),cliImporte($total),$id]);
                cliQuery($pdo,"UPDATE espacios SET estado='Disponible' WHERE id_espacio=? AND estado='Ocupado'",[$r['id_espacio']]);
            }
        } else throw new RuntimeException('Accion no permitida.');
        oniSincronizarTicket($pdo,$id);
        cliQuery($pdo,'INSERT INTO bitacora(id_usuario,accion,modulo,descripcion) VALUES(?,?,?,?)',[$uid,$accion,'Cliente','Registro '.$id.'; pago simulado cuando corresponda.']);
        $pdo->commit(); return $id;
    } catch(Throwable $e) {if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
