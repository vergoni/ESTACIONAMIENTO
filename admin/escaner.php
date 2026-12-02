<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
verificarRol('Administrador');
function escH($v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="es" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Escáner QR | ONI ESTACIONAMIENTO</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/escaner.css">

<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head>
<body>
<?php require __DIR__.'/../includes/sidebar.php'; ?>
<main class="main-content">
<?php require __DIR__.'/../includes/header.php'; ?>
<div class="dashboard-content">
<section class="welcome-section"><span class="section-tag">VALIDACIÓN DIGITAL</span><h1>Escáner QR</h1><p>Lee un código de ONI ESTACIONAMIENTO para consultar su comprobante.</p></section>
<div class="row g-3">
<div class="col-lg-7"><section class="panel scanner-panel"><div class="panel-heading"><h2><i class="bi bi-qr-code-scan"></i> Lector de comprobantes</h2></div>
<div class="scanner-stage" id="scannerStage"><div id="lectorQr"></div><div id="scannerPlaceholder" class="scanner-placeholder"><i class="bi bi-camera-video fs-1"></i><p>Esperando código QR</p></div></div>
<p id="estadoEscaner" class="scanner-status mt-3" role="status" aria-live="polite">Selecciona una opción para comenzar.</p>
<div class="d-flex flex-wrap gap-2"><button type="button" id="activarCamara" class="btn btn-primary"><i class="bi bi-camera-video"></i> Activar cámara</button><button type="button" id="detenerCamara" class="btn btn-outline-secondary" disabled>Detener cámara</button></div>
<div class="mt-3"><label for="imagenQr" class="form-label">Cargar imagen del QR (PNG o JPG)</label><input type="file" id="imagenQr" class="form-control" accept="image/png,image/jpeg"></div>
<noscript><p class="text-warning">Activa JavaScript para utilizar el lector.</p></noscript>
</section></div>
<div class="col-lg-5"><section class="panel mb-3"><div class="panel-heading"><h2><i class="bi bi-shield-check"></i> Validación</h2></div><p>El lector identifica el comprobante. La página de validación consulta MySQL y permite comparar el XML vigente.</p>
<div id="resultadoQr" class="scanner-result" hidden><p id="textoResultado" role="status"></p><a id="consultarTicket" class="btn btn-success" hidden>Consultar comprobante</a></div>
<form method="get" action="../validar_ticket.php" id="formCodigoManual" class="mt-3"><label for="codigoManual" class="form-label">Código de validación manual</label><input id="codigoManual" name="codigo" class="form-control" pattern="[a-fA-F0-9]{64}" minlength="64" maxlength="64" autocomplete="off" required><button class="btn btn-outline-info mt-2" type="submit">Consultar código</button></form></section>
</div>
</div><footer class="dashboard-footer">ONI ESTACIONAMIENTO | Escáner QR</footer></div></main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="../assets/js/dashboard.js"></script>
<script src="../assets/js/escaner.js"></script>
<script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
