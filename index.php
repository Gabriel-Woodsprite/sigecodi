<?php

declare(strict_types=1);
$pageTitle = 'Inicio';
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$bloqueosHoy = $pdo->query("
    SELECT motivo_tipo, descripcion, hora_inicio, hora_fin
    FROM bloqueos_agenda
    WHERE fecha = CURDATE()
    ORDER BY hora_inicio ASC
")->fetchAll();
?>

<section class="page-header">
	<div>
		<h1 class="page-title">Sistema de Gestión de Consultorio Dental Institucional</h1>
		<p class="page-description">Plataforma web para recepción, fichaje priorizado, expediente clínico electrónico, finanzas y reportes del Sistema DIF.</p>
	</div>
	<div class="no-print">
		<a class="btn btn-primary" href="<?= e(base_url('pages/login.php')) ?>">Ingresar al sistema</a>
		<a class="btn btn-secondary" href="<?= e(base_url('pantalla-turnos.php')) ?>" target="_blank">Abrir pantalla de turnos</a>
	</div>
</section>

<?php if (!empty($bloqueosHoy)): ?>
	<div class="alert alert-warning">
		<strong>Aviso de agenda institucional hoy:</strong>
		<?php foreach ($bloqueosHoy as $b): ?>
			<div><?= e(strtoupper($b['motivo_tipo'])) ?> (<?= e(substr($b['hora_inicio'], 0, 5)) ?> - <?= e(substr($b['hora_fin'], 0, 5)) ?>): <?= e($b['descripcion']) ?></div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<section class="grid-2" aria-label="Módulos principales">
	<article class="card">
		<div class="card-header">
			<h2 class="card-title">Recepción y Fichaje Digital</h2>
			<span class="badge badge-seguimiento">RF-01 a RF-03 · RF-10</span>
		</div>
		<p>Búsqueda rápida por CURP, nombre o folio, registro sin duplicados, generación de ficha digital y cola priorizada (seguimiento &gt; urgencia &gt; primera vez), además de modo campaña.</p>
		<a class="btn btn-secondary btn-sm" href="<?= e(base_url('pages/recepcion.php')) ?>">Ir a Recepción</a>
	</article>

	<article class="card">
		<div class="card-header">
			<h2 class="card-title">Expediente Clínico Electrónico</h2>
			<span class="badge badge-success">RF-05 a RF-08 · RF-11</span>
		</div>
		<p>Consulta de historial clínico con un clic, alertas de seguimiento pendiente, plantillas rápidas de procedimientos, cierre de consulta y emisión de ficha de pago.</p>
		<a class="btn btn-secondary btn-sm" href="<?= e(base_url('pages/odontologia.php')) ?>">Ir a Odontología</a>
	</article>

	<article class="card">
		<div class="card-header">
			<h2 class="card-title">Administración, KPIs y Reportes</h2>
			<span class="badge badge-warning">RF-09 · RF-12 · RF-13</span>
		</div>
		<p>Bloqueos de agenda (junta, capacitación, feriado), reportes periódicos en PDF/impresión y CSV/XLSX, y tablero de indicadores frente a metas institucionales.</p>
		<a class="btn btn-secondary btn-sm" href="<?= e(base_url('pages/administracion.php')) ?>">Ir a Administración</a>
	</article>

	<article class="card">
		<div class="card-header">
			<h2 class="card-title">Caja General y Comprobantes</h2>
			<span class="badge badge-seguimiento">Tabulador DIF</span>
		</div>
		<p>Consulta y validación de comprobantes de cobro digitales emitidos al cerrar consulta según el tabulador institucional (gratuito o cuota de recuperación).</p>
		<a class="btn btn-secondary btn-sm" href="<?= e(base_url('pages/caja.php')) ?>">Ir a Caja General</a>
	</article>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>