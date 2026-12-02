<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
verificarRol('Cliente');
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../modules/cliente_service.php';
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
$h=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$base=rtrim(BASE_URL,'/').'/';
$error=''; $c=[]; $svg='';
try {
    $c=cliIdentidad($pdo);
    $codigo=(string)$c['codigo_qr'];
    if(!cliValidarQr($c,$codigo)) throw new RuntimeException('Formato de credencial incorrecto.');
    require_once __DIR__.'/../vendor/autoload.php';
    $qr=\Endroid\QrCode\QrCode::create($codigo)->setSize(300)->setMargin(20);
    $svg=(new \Endroid\QrCode\Writer\SvgWriter())->write($qr)->getString();
} catch(Throwable $e) {
    error_log('ONI ESTACIONAMIENTO credencial: '.$e->getMessage());
    $error='No fue posible generar la credencial. Consulta al administrador.';
}
if(isset($_GET['archivo'])) {
    if($error || $_GET['archivo']!=='qr'){http_response_code(404);exit('Credencial no disponible.');}
    header('Content-Type: image/svg+xml');
    header('Content-Security-Policy: default-src \'none\'; sandbox');
    header('Content-Disposition: attachment; filename="credencial-oni-park.svg"');
    echo $svg; exit;
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mi credencial | ONI ESTACIONAMIENTO</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= $h($base) ?>assets/css/dashboard.css" rel="stylesheet"><link href="<?= $h($base) ?>assets/css/cliente.css" rel="stylesheet">
<style>@media print{body *{visibility:hidden!important}#credencialImprimible,#credencialImprimible *{visibility:visible!important}#credencialImprimible{position:absolute;left:0;top:0;width:100%;max-width:100%!important;color:#111!important;background:white!important;border:0!important;box-shadow:none!important}#credencialImprimible *{color:#111!important}}</style>
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body class="cliente-body">
<?php require __DIR__.'/../includes/sidebar_cliente.php'; ?>
<main class="main-content"><?php require __DIR__.'/../includes/header_cliente.php'; ?><div class="dashboard-content cliente-content">
<section class="welcome-section mb-4"><span class="section-tag">IDENTIFICACION PERSONAL</span><h1>Mi credencial</h1><p>Utiliza tu codigo QR para iniciar un estacionamiento.</p></section>
<?php if($error): ?><div class="alert alert-warning" role="alert"><?= $h($error) ?></div><?php else: ?>
<section class="panel p-4 mb-3 text-center" id="credencialImprimible" style="max-width:460px;margin-inline:auto"><h2>ONI ESTACIONAMIENTO</h2><p>Credencial de cliente</p><h3 class="h5"><?= $h($c['tipo_cliente']==='Anonimo'?'Cliente anónimo':($c['nombre']??'Cliente')) ?></h3><p><?= $h($c['tipo_cliente']) ?> · Cliente #<?= $h($c['id_cliente']) ?></p><img class="img-fluid rounded bg-white p-2 mb-3" width="300" height="300" alt="Codigo QR personal" src="data:image/svg+xml;base64,<?= $h(base64_encode($svg)) ?>"><p class="mb-0">Credencial personal e intransferible</p></section>
<div class="d-flex flex-wrap justify-content-center gap-2 mb-4"><a class="btn btn-outline-info" href="?archivo=qr"><i class="bi bi-download"></i> Descargar QR</a><button type="button" class="btn btn-outline-info" id="imprimirCredencial" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir credencial</button></div>
<section class="panel p-3 mb-3"><label for="codigoCredencial" class="form-label">Codigo para captura manual</label><input class="form-control font-monospace" id="codigoCredencial" readonly value="<?= $h($codigo) ?>" autocomplete="off"><small>Selecciona y copia el codigo si no tienes camara. No compartas tu credencial.</small></section>
<?php endif; ?><footer class="dashboard-footer mt-4">ONI ESTACIONAMIENTO · Pagos simulados</footer></div></main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= $h($base) ?>assets/js/dashboard.js"></script><script src="<?= $h($base) ?>assets/js/cliente.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
