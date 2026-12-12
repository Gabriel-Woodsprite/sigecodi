<?php

declare(strict_types=1);
$pageTitle = 'Caja General';
require_once __DIR__ . '/../includes/header.php';
require_role(['caja']);

$stmt = get_db()->query("
    SELECT c.id, c.folio_comprobante, c.monto_cuota, c.estado_caja, c.emitido_en, c.validado_en,
           p.nombre_completo AS paciente, p.curp, s.nombre_servicio
    FROM comprobantes_cobro c
    INNER JOIN pacientes p ON p.id = c.paciente_id
    INNER JOIN tabulador_servicios s ON s.id = c.servicio_id
    ORDER BY c.emitido_en DESC
    LIMIT 50
");
$comprobantes = $stmt->fetchAll();
?>

<section class="page-header">
	<div>
		<h1 class="page-title">Comprobantes de Cobro — Caja General</h1>
		<p class="page-description">Referencia de cuotas de recuperación o servicios gratuitos calculados según el tabulador institucional del DIF.</p>
	</div>
	<button type="button" class="btn btn-secondary no-print" onclick="window.print()">Imprimir listado</button>
</section>

<div class="card">
	<div class="table-responsive">
		<table class="data-table">
			<thead>
				<tr>
					<th>Folio Comprobante</th>
					<th>Paciente / CURP</th>
					<th>Servicio</th>
					<th>Monto Tabulador</th>
					<th>Estado</th>
					<th class="no-print">Acción</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($comprobantes as $c): ?>
					<tr>
						<td><strong><?= e($c['folio_comprobante']) ?></strong><br><small><?= e($c['emitido_en']) ?></small></td>
						<td><?= e($c['paciente']) ?><br><small><?= e($c['curp']) ?></small></td>
						<td><?= e($c['nombre_servicio']) ?></td>
						<td>
							<?php if ((float)$c['monto_cuota'] <= 0): ?>
								<span class="badge badge-success">Gratuito ($0.00)</span>
							<?php else: ?>
								<strong>$<?= number_format((float)$c['monto_cuota'], 2) ?> MXN</strong>
							<?php endif; ?>
						</td>
						<td>
							<?php if ($c['estado_caja'] === 'validado_caja'): ?>
								<span class="badge badge-success">Validado</span>
							<?php else: ?>
								<span class="badge badge-warning">Pendiente</span>
							<?php endif; ?>
						</td>
						<td class="no-print">
							<?php if ($c['estado_caja'] === 'pendiente_caja'): ?>
								<button type="button" class="btn btn-primary btn-sm btn-validar-caja" data-id="<?= (int)$c['id'] ?>">Marcar validado</button>
							<?php else: ?>
								<small><?= e($c['validado_en'] ?? '') ?></small>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>