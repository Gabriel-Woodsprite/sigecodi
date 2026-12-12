<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_role(['administrador']);

$pdo = get_db();
$user = current_user();
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!verify_csrf($_POST['csrf_token'] ?? '')) {
		$error = 'Token CSRF inválido.';
	} else {
		$accion = (string)($_POST['accion_form'] ?? '');
		if ($accion === 'crear_bloqueo') {
			$fecha = trim((string)($_POST['fecha'] ?? ''));
			$hInicio = trim((string)($_POST['hora_inicio'] ?? ''));
			$hFin = trim((string)($_POST['hora_fin'] ?? ''));
			$motivoTipo = (string)($_POST['motivo_tipo'] ?? 'junta');
			$descripcion = trim((string)($_POST['descripcion'] ?? ''));

			if ($fecha === '' || $hInicio === '' || $hFin === '' || !in_array($motivoTipo, ['junta', 'capacitacion', 'feriado'], true) || $descripcion === '') {
				$error = 'Completa todos los campos para registrar el bloqueo de agenda.';
			} else {
				$stmt = $pdo->prepare("
                    INSERT INTO bloqueos_agenda (fecha, hora_inicio, hora_fin, motivo_tipo, descripcion, creado_por)
                    VALUES (:fecha, :hi, :hf, :tipo, :desc, :uid)
                ");
				$stmt->execute([
					':fecha' => $fecha,
					':hi' => $hInicio,
					':hf' => $hFin,
					':tipo' => $motivoTipo,
					':desc' => $descripcion,
					':uid' => $user['id'],
				]);
				$mensaje = 'Bloqueo de agenda registrado.';
			}
		} elseif ($accion === 'actualizar_meta') {
			$meta = filter_input(INPUT_POST, 'meta_atenciones', FILTER_VALIDATE_INT);
			if (!$meta || $meta < 1) {
				$error = 'Ingresa una meta mensual válida.';
			} else {
				$anio = (int)date('Y');
				$mes = (int)date('n');
				$stmt = $pdo->prepare("
                    INSERT INTO metas_mensuales (anio, mes, meta_atenciones)
                    VALUES (:a, :m, :meta)
                    ON DUPLICATE KEY UPDATE meta_atenciones = VALUES(meta_atenciones)
                ");
				$stmt->execute([':a' => $anio, ':m' => $mes, ':meta' => $meta]);
				$mensaje = 'Meta mensual actualizada.';
			}
		}
	}
}

$periodo = (string)($_GET['periodo'] ?? 'mensual');
if (!in_array($periodo, ['diario', 'semanal', 'mensual'], true)) {
	$periodo = 'mensual';
}

$condicionFecha = match ($periodo) {
	'diario' => "DATE(e.creado_en) = CURDATE()",
	'semanal' => "YEARWEEK(e.creado_en, 1) = YEARWEEK(CURDATE(), 1)",
	'mensual' => "YEAR(e.creado_en) = YEAR(CURDATE()) AND MONTH(e.creado_en) = MONTH(CURDATE())",
};

$stmtRep = $pdo->query("
    SELECT e.id, e.creado_en, p.nombre_completo AS paciente, p.curp,
           s.nombre_servicio, e.procedimiento_realizado, e.estado_tratamiento, u.nombre_completo AS odontologo
    FROM expedientes_atenciones e
    INNER JOIN pacientes p ON p.id = e.paciente_id
    INNER JOIN tabulador_servicios s ON s.id = e.servicio_id
    INNER JOIN usuarios u ON u.id = e.odontologo_id
    WHERE {$condicionFecha}
    ORDER BY e.creado_en DESC
");
$atencionesPeriodo = $stmtRep->fetchAll();

// Exportación CSV / XLSX compatible con Excel (RF-12)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename="reporte_sigecodi_' . $periodo . '_' . date('Ymd') . '.csv"');
	$out = fopen('php://output', 'w');
	fputcsv($out, ['ID', 'Fecha/Hora', 'Paciente', 'CURP', 'Servicio', 'Procedimiento', 'Estado Tratamiento', 'Odontólogo']);
	foreach ($atencionesPeriodo as $row) {
		fputcsv($out, [
			$row['id'],
			$row['creado_en'],
			$row['paciente'],
			$row['curp'],
			$row['nombre_servicio'],
			$row['procedimiento_realizado'],
			$row['estado_tratamiento'],
			$row['odontologo'],
		]);
	}
	fclose($out);
	exit;
}

// KPIs del mes actual (RF-13)
$atendidosMes = (int)$pdo->query("
    SELECT COUNT(*) FROM expedientes_atenciones
    WHERE YEAR(creado_en) = YEAR(CURDATE()) AND MONTH(creado_en) = MONTH(CURDATE())
")->fetchColumn();

$ausentesMes = (int)$pdo->query("
    SELECT COUNT(*) FROM turnos_cola
    WHERE estado = 'ausente' AND YEAR(hora_llegada) = YEAR(CURDATE()) AND MONTH(hora_llegada) = MONTH(CURDATE())
")->fetchColumn();

$totalTurnosMes = $atendidosMes + $ausentesMes;
$tasaAusentismo = $totalTurnosMes > 0 ? round(($ausentesMes / $totalTurnosMes) * 100, 1) : 0.0;

$stmtMeta = $pdo->prepare("SELECT meta_atenciones FROM metas_mensuales WHERE anio = :a AND mes = :m");
$stmtMeta->execute([':a' => (int)date('Y'), ':m' => (int)date('n')]);
$metaActual = (int)($stmtMeta->fetchColumn() ?: 280);
$cumplimientoPct = $metaActual > 0 ? min(100, round(($atendidosMes / $metaActual) * 100, 1)) : 0.0;

$bloqueos = $pdo->query("SELECT * FROM bloqueos_agenda ORDER BY fecha DESC, hora_inicio DESC LIMIT 15")->fetchAll();

$pageTitle = 'Administración, KPIs y Reportes';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-header">
	<div>
		<h1 class="page-title">Administración, KPIs y Reportabilidad Institucional</h1>
		<p class="page-description">Indicadores frente a metas del DIF, bloqueos de agenda y reportes periódicos.</p>
	</div>
	<div class="no-print">
		<a class="btn btn-secondary" href="?periodo=<?= e($periodo) ?>&export=csv">Exportar CSV / Excel</a>
		<button type="button" class="btn btn-primary" onclick="window.print()">Imprimir / Guardar PDF</button>
	</div>
</section>

<?php if ($mensaje !== ''): ?>
	<div class="alert alert-success"><?= e($mensaje) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
	<div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<!-- Tablero de KPIs (RF-13) -->
<section class="grid-4" style="margin-bottom: var(--spacing-lg);">
	<div class="card">
		<div class="kpi-label">Atenciones del mes</div>
		<div class="kpi-value"><?= $atendidosMes ?></div>
		<small class="page-description">Meta institucional: <?= $metaActual ?></small>
	</div>
	<div class="card">
		<div class="kpi-label">Cumplimiento de meta</div>
		<div class="kpi-value"><?= $cumplimientoPct ?>%</div>
		<div class="progress-bar-wrap">
			<div class="progress-bar-fill" style="width: <?= $cumplimientoPct ?>%;"></div>
		</div>
	</div>
	<div class="card">
		<div class="kpi-label">Tasa de ausentismo</div>
		<div class="kpi-value"><?= $tasaAusentismo ?>%</div>
		<small class="page-description"><?= $ausentesMes ?> turno(s) ausentes en el mes</small>
	</div>
	<div class="card">
		<div class="kpi-label">Registros en periodo (<?= e($periodo) ?>)</div>
		<div class="kpi-value"><?= count($atencionesPeriodo) ?></div>
		<small class="page-description">Consultas cerradas con ECE</small>
	</div>
</section>

<div class="grid-2" style="margin-bottom: var(--spacing-lg);">
	<section class="card no-print">
		<div class="card-header">
			<h2 class="card-title">Bloqueos Institucionales de Agenda (RF-09)</h2>
		</div>
		<form method="post" action="">
			<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
			<input type="hidden" name="accion_form" value="crear_bloqueo">

			<div class="form-group">
				<label class="form-label" for="motivo_tipo">Categoría del bloqueo</label>
				<select class="form-control" id="motivo_tipo" name="motivo_tipo" required>
					<option value="junta">Junta de personal</option>
					<option value="capacitacion">Capacitación</option>
					<option value="feriado">Feriado</option>
				</select>
			</div>
			<div class="grid-3">
				<div class="form-group">
					<label class="form-label" for="fecha">Fecha</label>
					<input class="form-control" type="date" id="fecha" name="fecha" required>
				</div>
				<div class="form-group">
					<label class="form-label" for="hora_inicio">Hora inicio</label>
					<input class="form-control" type="time" id="hora_inicio" name="hora_inicio" value="07:00" required>
				</div>
				<div class="form-group">
					<label class="form-label" for="hora_fin">Hora fin</label>
					<input class="form-control" type="time" id="hora_fin" name="hora_fin" value="16:00" required>
				</div>
			</div>
			<div class="form-group">
				<label class="form-label" for="descripcion">Descripción / Motivo</label>
				<input class="form-control" type="text" id="descripcion" name="descripcion" required>
			</div>
			<button type="submit" class="btn btn-primary">Registrar bloqueo</button>
		</form>
	</section>

	<section class="card no-print">
		<div class="card-header">
			<h2 class="card-title">Meta Mensual de Atenciones</h2>
		</div>
		<form method="post" action="">
			<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
			<input type="hidden" name="accion_form" value="actualizar_meta">
			<div class="form-group">
				<label class="form-label" for="meta_atenciones">Meta de pacientes atendidos (<?= date('m/Y') ?>)</label>
				<input class="form-control" type="number" id="meta_atenciones" name="meta_atenciones" min="1" value="<?= $metaActual ?>" required>
			</div>
			<button type="submit" class="btn btn-secondary">Guardar meta</button>
		</form>

		<h3 style="margin-top: var(--spacing-lg);">Bloqueos recientes</h3>
		<div class="table-responsive">
			<table class="data-table">
				<thead>
					<tr>
						<th>Fecha</th>
						<th>Horario</th>
						<th>Tipo</th>
						<th>Motivo</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($bloqueos as $bl): ?>
						<tr>
							<td><?= e($bl['fecha']) ?></td>
							<td><?= e(substr($bl['hora_inicio'], 0, 5)) ?> - <?= e(substr($bl['hora_fin'], 0, 5)) ?></td>
							<td><span class="badge badge-warning"><?= e($bl['motivo_tipo']) ?></span></td>
							<td><?= e($bl['descripcion']) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>
</div>

<section class="card">
	<div class="card-header">
		<h2 class="card-title">Reporte Institucional de Atenciones (RF-12)</h2>
		<div class="no-print">
			<a class="btn btn-sm <?= $periodo === 'diario' ? 'btn-primary' : 'btn-secondary' ?>" href="?periodo=diario">Diario</a>
			<a class="btn btn-sm <?= $periodo === 'semanal' ? 'btn-primary' : 'btn-secondary' ?>" href="?periodo=semanal">Semanal</a>
			<a class="btn btn-sm <?= $periodo === 'mensual' ? 'btn-primary' : 'btn-secondary' ?>" href="?periodo=mensual">Mensual</a>
		</div>
	</div>
	<div class="table-responsive">
		<table class="data-table">
			<thead>
				<tr>
					<th>Fecha</th>
					<th>Paciente</th>
					<th>Servicio Tabulador</th>
					<th>Procedimiento</th>
					<th>Estado</th>
					<th>Odontólogo</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($atencionesPeriodo)): ?>
					<tr>
						<td colspan="6">Sin atenciones registradas en el periodo seleccionado.</td>
					</tr>
				<?php else: ?>
					<?php foreach ($atencionesPeriodo as $r): ?>
						<tr>
							<td><?= e(substr($r['creado_en'], 0, 16)) ?></td>
							<td><?= e($r['paciente']) ?><br><small><?= e($r['curp']) ?></small></td>
							<td><?= e($r['nombre_servicio']) ?></td>
							<td><?= e($r['procedimiento_realizado']) ?></td>
							<td><span class="badge badge-success"><?= e($r['estado_tratamiento']) ?></span></td>
							<td><?= e($r['odontologo']) ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>