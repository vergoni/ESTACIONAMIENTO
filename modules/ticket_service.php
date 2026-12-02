<?php
/** ONI ESTACIONAMIENTO: servicio de comprobantes. PHP 8.1+, DOM, PDO. */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

function oniTicketUrl(string $codigo): string {
    return rtrim(BASE_URL, '/') . '/validar_ticket.php?codigo=' . rawurlencode($codigo);
}

/** Genera o actualiza el ticket. Participa en la transaccion del llamador si existe. */
function oniSincronizarTicket(PDO $pdo, int $id): array {
    $propia = !$pdo->inTransaction();
    if ($propia) $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT r.*, v.placa, c.tipo_cliente, e.numero FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo JOIN clientes c ON c.id_cliente=v.id_cliente JOIN espacios e ON e.id_espacio=r.id_espacio WHERE r.id_registro=? FOR UPDATE');
        $s->execute([$id]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        if (!$r) throw new RuntimeException('Registro inexistente.');
        $s = $pdo->prepare('SELECT * FROM tickets WHERE id_registro=? FOR UPDATE');
        $s->execute([$id]);
        $t = $s->fetch(PDO::FETCH_ASSOC);
        $codigo = $t ? $t['codigo_validacion'] : bin2hex(random_bytes(32));
        $url = oniTicketUrl($codigo);
        if (strlen($url)>255) throw new RuntimeException('BASE_URL demasiado larga.');
        $estado = match($r['estado_registro']) {
            'Activo' => 'Valido', 'Finalizado' => 'Utilizado', 'Cancelado' => 'Cancelado',
            default => throw new RuntimeException('Estado desconocido.')
        };
        $doc = new DOMDocument('1.0','UTF-8');
        $doc->formatOutput = true;
        $root = $doc->createElement('ticket');
        $root->setAttribute('version','1.0');
        $doc->appendChild($root);
        $campos = ['emisor'=>'ONI PARK','codigo_validacion'=>$codigo,'folio'=>$r['folio'],'placa'=>$r['placa'],'tipo_cliente'=>$r['tipo_cliente'],'espacio'=>$r['numero'],'entrada'=>$r['entrada'],'salida'=>$r['salida']??'','horas_contratadas'=>$r['horas_contratadas'],'horas_cobradas'=>$r['horas_cobradas'],'precio_hora'=>$r['precio_hora'],'porcentaje_descuento'=>$r['porcentaje_descuento'],'subtotal'=>$r['subtotal'],'descuento'=>$r['descuento'],'excedente'=>$r['excedente'],'total'=>$r['total'],'moneda'=>'MXN','estado_pago'=>$r['estado_pago'],'estado_ticket'=>$estado,'pago_simulado'=>'true'];
        foreach ($campos as $nombre=>$valor) {
            $n=$doc->createElement($nombre);
            $n->appendChild($doc->createTextNode((string)$valor));
            $root->appendChild($n);
        }
        $xml=$doc->saveXML();
        if ($xml===false) throw new RuntimeException('No se pudo generar XML.');
        if ($t) {
            $s=$pdo->prepare('UPDATE tickets SET cadena_xml=?, codigo_qr=?, estado=?, ruta_xml=NULL, ruta_qr=NULL WHERE id_ticket=?');
            $s->execute([$xml,$url,$estado,$t['id_ticket']]);
            $tid=(int)$t['id_ticket'];
        } else {
            $s=$pdo->prepare('INSERT INTO tickets (id_registro,codigo_validacion,codigo_qr,cadena_xml,estado) VALUES (?,?,?,?,?)');
            $s->execute([$id,$codigo,$url,$xml,$estado]);
            $tid=(int)$pdo->lastInsertId();
        }
        if ($propia) $pdo->commit();
        return ['id_ticket'=>$tid,'codigo_validacion'=>$codigo,'codigo_qr'=>$url,'cadena_xml'=>$xml,'estado'=>$estado];
    } catch (Throwable $e) {
        if ($propia && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function oniConsultarTicket(PDO $pdo, string $codigo): ?array {
    if (!preg_match('/\A[a-f0-9]{64}\z/D',$codigo)) return null;
    $s=$pdo->prepare('SELECT t.*,r.folio,r.estado_pago,r.total,r.entrada,r.salida FROM tickets t JOIN registros r ON r.id_registro=t.id_registro WHERE t.codigo_validacion=?');
    $s->execute([$codigo]);
    return $s->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Compara el archivo exacto con la version vigente. No interpreta XML externo. */
function oniValidarXml(PDO $pdo, string $codigo, string $xml): bool {
    if (strlen($xml)>65536) return false;
    $t=oniConsultarTicket($pdo,$codigo);
    return $t!==null && $t['estado']!=='Cancelado' && hash_equals($t['cadena_xml'],$xml);
}

/** QR SVG local mediante endroid/qr-code 5.x. No guarda archivos publicos. */
function oniTicketQrSvg(string $codigo): string {
    if (!preg_match('/\A[a-f0-9]{64}\z/D',$codigo)) throw new InvalidArgumentException('Codigo invalido.');
    $autoload=__DIR__.'/../vendor/autoload.php';
    if (!is_file($autoload)) throw new RuntimeException('Falta instalar endroid/qr-code.');
    require_once $autoload;
    $qr=\Endroid\QrCode\QrCode::create(oniTicketUrl($codigo))->setSize(300)->setMargin(20);
    return (new \Endroid\QrCode\Writer\SvgWriter())->write($qr)->getString();
}
