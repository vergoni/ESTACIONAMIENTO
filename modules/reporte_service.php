<?php
declare(strict_types=1);

// Servicio de solo lectura. Los controladores deben verificar el rol.
function reporte_fecha($valor, string $defecto): string {
    if ($valor === null || $valor === '') return $defecto;
    if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valor)) throw new InvalidArgumentException('Fecha incorrecta.');
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    if (!$d || $d->format('Y-m-d') !== $valor || $valor < '1000-01-01' || $valor > '9998-12-31') throw new InvalidArgumentException('Fecha incorrecta.');
    return $valor;
}
function reporte_filtros(array $datos): array {
    $f = ['desde'=>reporte_fecha($datos['desde'] ?? null,date('Y-m-01')), 'hasta'=>reporte_fecha($datos['hasta'] ?? null,date('Y-m-d'))];
    if ($f['desde'] > $f['hasta']) throw new InvalidArgumentException('El intervalo de fechas no es valido.');
    foreach (['nombre','rfc','placa','tipo_cliente','operador','folio'] as $k) {
        $v = $datos[$k] ?? '';
        if (!is_string($v) && !is_int($v)) throw new InvalidArgumentException('Filtro incorrecto.');
        $f[$k] = trim((string)$v);
        if (strlen($f[$k]) > 150) throw new InvalidArgumentException('Filtro demasiado largo.');
    }
    if (!in_array($f['tipo_cliente'],['','Anonimo','Pensionado'],true)) throw new InvalidArgumentException('Tipo de cliente incorrecto.');
    if ($f['operador'] !== '' && (!ctype_digit($f['operador']) || (int)$f['operador'] < 1)) throw new InvalidArgumentException('Operador incorrecto.');
    return $f;
}
function reporte_consulta(PDO $pdo,string $sql,array $params=[]): array {
    $s=$pdo->prepare($sql); $s->execute($params); return $s->fetchAll(PDO::FETCH_ASSOC);
}
function reporte_datos(PDO $pdo,array $entrada,?int $idCliente=null,?int $idAsistencia=null): array {
    $f=reporte_filtros($entrada);
    if ($idCliente !== null && $idCliente < 1 || $idAsistencia !== null && $idAsistencia < 1) throw new InvalidArgumentException('Alcance incorrecto.');
    $desde=$f['desde'].' 00:00:00';
    $hasta=(new DateTimeImmutable($f['hasta']))->modify('+1 day')->format('Y-m-d').' 00:00:00';
    $joins=' FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo JOIN clientes c ON c.id_cliente=v.id_cliente JOIN tipos_vehiculo tv ON tv.id_tipo=v.id_tipo JOIN espacios e ON e.id_espacio=r.id_espacio JOIN usuarios u ON u.id_usuario=r.id_usuario_entrada LEFT JOIN asistencias a ON a.id_asistencia=r.id_asistencia LEFT JOIN asignaciones_turno atn ON atn.id_asignacion=a.id_asignacion LEFT JOIN operadores o ON o.id_operador=atn.id_operador ';
    $w=['1=1']; $p=[];
    foreach (['nombre'=>'c.nombre','rfc'=>'c.rfc','placa'=>'v.placa','folio'=>'r.folio'] as $k=>$col) {
        if ($f[$k] !== '') { $w[]="LOCATE(?, $col)>0"; $p[]=$f[$k]; }
    }
    if ($f['tipo_cliente'] !== '') {$w[]='c.tipo_cliente=?';$p[]=$f['tipo_cliente'];}
    if ($f['operador'] !== '') {$w[]='(o.id_operador=? OR (r.id_asistencia IS NULL AND r.id_usuario_entrada=(SELECT id_usuario FROM operadores WHERE id_operador=?)))';$p[]=(int)$f['operador'];$p[]=(int)$f['operador'];}
    if ($idCliente !== null) {$w[]='c.id_cliente=?';$p[]=$idCliente;}
    if ($idAsistencia !== null) {$w[]='r.id_asistencia=?';$p[]=$idAsistencia;}
    $base=implode(' AND ',$w);
    $wr=$base.' AND r.entrada>=? AND r.entrada<?'; $pr=array_merge($p,[$desde,$hasta]);
    $wp=$base." AND pg.estado='Pagado' AND pg.fecha_pago>=? AND pg.fecha_pago<?"; $pp=array_merge($p,[$desde,$hasta]);
    $pj=$joins.' JOIN pagos pg ON pg.id_registro=r.id_registro ';
    $resumen=reporte_consulta($pdo,"SELECT COUNT(*) registros, COUNT(DISTINCT CASE WHEN r.estado_registro<>'Cancelado' THEN c.id_cliente END) clientes, COALESCE(SUM(CASE WHEN r.estado_registro<>'Cancelado' THEN r.descuento ELSE 0 END),0) descuentos, COALESCE(SUM(CASE WHEN r.estado_registro<>'Cancelado' THEN r.total ELSE 0 END),0) total_registrado, COALESCE(SUM(r.estado_registro='Activo'),0) activos, COALESCE(SUM(r.estado_registro='Finalizado'),0) finalizados, COALESCE(SUM(r.estado_registro='Cancelado'),0) cancelados $joins WHERE $wr",$pr)[0];
    $resumen['ingresos']=reporte_consulta($pdo,"SELECT COALESCE(SUM(pg.monto),0) total $pj WHERE $wp",$pp)[0]['total'];
    $registros=reporte_consulta($pdo,"SELECT r.id_registro,r.folio,r.entrada,r.salida,r.horas_cobradas,r.subtotal,r.descuento,r.excedente,r.total,r.estado_pago,r.estado_registro,v.placa,c.tipo_cliente,COALESCE(c.nombre,'Anonimo') cliente,c.rfc,tv.nombre tipo_vehiculo,e.numero espacio,u.nombre usuario_entrada $joins WHERE $wr ORDER BY r.entrada DESC,r.id_registro DESC LIMIT 5001",$pr);
    $truncado=count($registros)>5000; if($truncado) array_pop($registros);
    $ingresos=reporte_consulta($pdo,"SELECT DATE(pg.fecha_pago) fecha,SUM(pg.monto) total $pj WHERE $wp GROUP BY DATE(pg.fecha_pago) ORDER BY fecha",$pp);
    $clientes=reporte_consulta($pdo,"SELECT c.tipo_cliente etiqueta,COUNT(DISTINCT c.id_cliente) cantidad $joins WHERE $wr AND r.estado_registro<>'Cancelado' GROUP BY c.tipo_cliente",$pr);
    $vehiculos=reporte_consulta($pdo,"SELECT tv.nombre etiqueta,COUNT(*) cantidad $joins WHERE $wr AND r.estado_registro<>'Cancelado' GROUP BY tv.nombre",$pr);
    $ocupacion=[]; $operadores=[]; $periodos=[];
    if ($idCliente===null && $idAsistencia===null) {
        $ocupacion=reporte_consulta($pdo,'SELECT estado etiqueta,COUNT(*) cantidad FROM espacios GROUP BY estado');
        $operadores=reporte_consulta($pdo,'SELECT o.id_operador,u.nombre,o.numero_empleado FROM operadores o JOIN usuarios u ON u.id_usuario=o.id_usuario ORDER BY u.nombre');
        $periodos=reporte_consulta($pdo,"SELECT COALESCE(SUM(CASE WHEN DATE(pg.fecha_pago)=CURDATE() THEN pg.monto ELSE 0 END),0) hoy, COALESCE(SUM(CASE WHEN YEARWEEK(pg.fecha_pago,3)=YEARWEEK(CURDATE(),3) THEN pg.monto ELSE 0 END),0) semana, COALESCE(SUM(CASE WHEN YEAR(pg.fecha_pago)=YEAR(CURDATE()) AND MONTH(pg.fecha_pago)=MONTH(CURDATE()) THEN pg.monto ELSE 0 END),0) mes $pj WHERE $base AND pg.estado='Pagado' AND pg.fecha_pago<=NOW()",$p)[0];
    }
    return compact('f','resumen','registros','truncado','ingresos','clientes','vehiculos','ocupacion','operadores','periodos');
}
