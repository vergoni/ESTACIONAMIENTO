<?php
declare(strict_types=1);

// Todas las fechas se calculan con el reloj de MySQL.
function asistenciaOperador(PDO $pdo, int $usuario): array {
    $q = $pdo->prepare("SELECT o.* FROM operadores o JOIN usuarios u ON u.id_usuario=o.id_usuario WHERE o.id_usuario=? AND o.estado='Activo' AND u.estado='Activo'");
    $q->execute([$usuario]);
    $o=$q->fetch(PDO::FETCH_ASSOC);
    if (!$o) throw new RuntimeException('Operador no disponible.');
    return $o;
}

function asistenciaTurno(PDO $pdo, int $usuario): ?array {
    $o=asistenciaOperador($pdo,$usuario);
    $q=$pdo->prepare("SELECT a.id_asignacion,t.nombre,t.hora_entrada,t.hora_salida,t.tolerancia_minutos,t.limite_falta_minutos,a.fecha_inicio,a.fecha_fin FROM asignaciones_turno a JOIN turnos t ON t.id_turno=a.id_turno WHERE a.id_operador=? AND a.estado='Activa' AND t.estado='Activo' AND a.fecha_inicio<=CURDATE() AND (a.fecha_fin IS NULL OR a.fecha_fin>=DATE_SUB(CURDATE(),INTERVAL 1 DAY))");
    $q->execute([$o['id_operador']]);
    $ahora=new DateTimeImmutable($pdo->query('SELECT NOW()')->fetchColumn());
    $candidatos=[];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $a) {
        foreach ([0,1] as $dias) {
            $fecha=$ahora->modify("-$dias days")->format('Y-m-d');
            if ($fecha<$a['fecha_inicio'] || ($a['fecha_fin']!==null && $fecha>$a['fecha_fin'])) continue;
            $inicio=new DateTimeImmutable($fecha.' '.$a['hora_entrada']);
            $fin=new DateTimeImmutable($fecha.' '.$a['hora_salida']);
            if ($fin<=$inicio) $fin=$fin->modify('+1 day');
            if ($ahora<$inicio->modify('-30 minutes') || $ahora>=$fin) continue;
            $a['fecha']=$fecha;
            $a['entrada_programada']=$inicio->format('Y-m-d H:i:s');
            $a['salida_programada']=$fin->format('Y-m-d H:i:s');
            $candidatos[]=$a;
        }
    }
    if(count($candidatos)>1) throw new RuntimeException('Existen turnos superpuestos. Contacta al administrador.');
    return $candidatos[0]??null;
}

function asistenciaActual(PDO $pdo,int $usuario): ?array {
    $o=asistenciaOperador($pdo,$usuario);
    $q=$pdo->prepare("SELECT s.*,t.nombre AS turno FROM asistencias s JOIN asignaciones_turno a ON a.id_asignacion=s.id_asignacion JOIN turnos t ON t.id_turno=a.id_turno WHERE a.id_operador=? AND s.estado_turno='En curso' ORDER BY s.id_asistencia DESC LIMIT 1");
    $q->execute([$o['id_operador']]);
    return $q->fetch(PDO::FETCH_ASSOC)?:null;
}

function asistenciaRegistrar(PDO $pdo,int $usuario,string $codigo,string $accion): array {
    if(!in_array($accion,['entrada','salida'],true)) throw new InvalidArgumentException('Accion incorrecta.');
    if($pdo->inTransaction()) throw new LogicException('La asistencia requiere su propia transaccion.');
    $pdo->beginTransaction();
    try {
        $q=$pdo->prepare('SELECT id_operador FROM operadores WHERE id_usuario=? FOR UPDATE');
        $q->execute([$usuario]);
        if(!$q->fetchColumn()) throw new RuntimeException('Operador no encontrado.');
        $o=asistenciaOperador($pdo,$usuario);
        if(!hash_equals((string)$o['codigo_qr'],trim($codigo))) throw new RuntimeException('Credencial QR incorrecta.');
        $actual=asistenciaActual($pdo,$usuario);
        $ahora=(string)$pdo->query('SELECT NOW()')->fetchColumn();
        if($accion==='salida') {
            if(!$actual) throw new RuntimeException('No tienes un turno en curso.');
            $id=(int)$actual['id_asistencia'];
            $q=$pdo->prepare("UPDATE asistencias SET salida_real=?,estado_turno='Finalizado' WHERE id_asistencia=?");
            $q->execute([$ahora,$id]);
            $estado=$actual['estado'];
        } else {
            if($actual) throw new RuntimeException('Ya tienes un turno en curso.');
            $t=asistenciaTurno($pdo,$usuario);
            if(!$t) throw new RuntimeException('No hay un turno disponible en este horario.');
            $q=$pdo->prepare('SELECT id_asistencia FROM asistencias WHERE id_asignacion=? AND fecha=? FOR UPDATE');
            $q->execute([$t['id_asignacion'],$t['fecha']]);
            if($q->fetchColumn()) throw new RuntimeException('La asistencia de este turno ya fue registrada.');
            $segundos=max(0,strtotime($ahora)-strtotime($t['entrada_programada']));
            $minutos=(int)ceil($segundos/60);
            $estado=$segundos>(int)$t['limite_falta_minutos']*60?'Falta':($segundos>(int)$t['tolerancia_minutos']*60?'Retardo':'Asistencia');
            $q=$pdo->prepare('INSERT INTO asistencias (id_asignacion,fecha,entrada_programada,salida_programada,entrada_real,minutos_retardo,estado,estado_turno,observaciones) VALUES (?,?,?,?,?,?,?,?,?)');
            $q->execute([$t['id_asignacion'],$t['fecha'],$t['entrada_programada'],$t['salida_programada'],$estado==='Falta'?null:$ahora,$minutos,$estado,$estado==='Falta'?'Finalizado':'En curso',$estado==='Falta'?'Llegada fuera del limite: '.$ahora:null]);
            $id=(int)$pdo->lastInsertId();
        }
        $q=$pdo->prepare('INSERT INTO bitacora (id_usuario,accion,modulo,descripcion) VALUES (?,?,?,?)');
        $q->execute([$usuario,$accion==='entrada'?'Registro de asistencia':'Salida laboral','Asistencias','Asistencia #'.$id.' - '.$estado]);
        $pdo->commit();
        return ['id_asistencia'=>$id,'estado'=>$estado,'fecha_hora'=>$ahora];
    } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}

function asistenciaHistorial(PDO $pdo,int $usuario): array {
    $o=asistenciaOperador($pdo,$usuario);
    $q=$pdo->prepare('SELECT s.*,t.nombre AS turno FROM asistencias s JOIN asignaciones_turno a ON a.id_asignacion=s.id_asignacion JOIN turnos t ON t.id_turno=a.id_turno WHERE a.id_operador=? ORDER BY s.fecha DESC,s.id_asistencia DESC LIMIT 100');
    $q->execute([$o['id_operador']]);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}
