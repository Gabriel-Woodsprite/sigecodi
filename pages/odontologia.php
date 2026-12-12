<?php

declare(strict_types=1);
$pageTitle = 'Expediente Clínico';
require_once __DIR__ . '/../includes/header.php';
require_role(['odontologo']);

$pdo = get_db();
$user = current_user();
$mensaje = '';
$error = '';
$comprobanteEmitido = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion_form'] ?? '') === 'cerrar_consulta') {
	if (!verify_csrf($_POST['csrf_token'] ?? '')) {
		$error = 'Token CSRF inválido.';
	} else {
		$turnoId = filter_input(INPUT_POST, 'turno_id', FILTER_VALIDATE_INT);
		$pacienteId = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
		$servicioId = filter_input(INPUT_POST, 'servicio_id', FILTER_VALIDATE_INT);
		$piezaDental = trim((string)($_POST['pieza_dental'] ?? 'General'));
		$diagnostico = trim((string)($_POST['diagnostico'] ?? ''));
		$procedimiento = trim((string)($_POST['procedimiento_realizado'] ?? ''));
		$observaciones = trim((string)($_POST['observaciones'] ?? ''));
		$estadoTratamiento = (string)($_POST['estado_tratamiento'] ?? 'completo');
		$fechaSeguimiento = trim((string)($_POST['fecha_seguimiento'] ?? ''));

		if (!$pacienteId || !$servicioId || $diagnostico === '' || $procedimiento === '' || !in_array($estadoTratamiento, ['completo', 'pendiente_sesion'], true)) {
			$error = 'Completa el servicio, diagnóstico, procedimiento y estado del tratamiento antes de cerrar la consulta.';
		} else {
			$pdo->beginTransaction();
			try {
				$stmtSrv = $pdo->prepare("SELECT id, nombre_servicio, cuota_recuperacion FROM tabulador_servicios WHERE id = :id AND activo = 1");
				$stmtSrv->execute([':id' => $servicioId]);
				$servicio = $stmtSrv->fetch();
				if (!$servicio) {
					throw new RuntimeException('Servicio del tabulador no encontrado.');
				}

				$stmtExp = $pdo->prepare("
                    INSERT INTO expedientes_atenciones
                        (paciente_id, turno_id, odontologo_id, servicio_id, pieza_dental, diagnostico, procedimiento_realizado, observaciones, estado_tratamiento, fecha_seguimiento)
                    VALUES
                        (:pid, :tid, :oid, :sid, :pieza, :diag, :proc, :obs, :est, :fseg)
                ");
				$stmtExp->execute([
					':pid' => $pacienteId,
					':tid' => $turnoId ?: null,
					':oid' => $user['id'],
					':sid' => $servicioId,
					':pieza' => $piezaDental !== '' ? $piezaDental : 'General',
					':diag' => $diagnostico,
					':proc' => $procedimiento,
					':obs' => $observaciones,
					':est' => $estadoTratamiento,
					':fseg' => $fechaSeguimiento !== '' ? $fechaSeguimiento : null,
				]);
				$atencionId = (int)$pdo->lastInsertId();

				if ($turnoId) {
					$stmtTurno = $pdo->prepare("UPDATE turnos_cola SET estado = 'atendido', hora_fin_atencion = NOW() WHERE id = :tid");
					$stmtTurno->execute([':tid' => $turnoId]);
				}

				$folioComp = 'COMP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
				$monto = (float)$servicio['cuota_recuperacion'];

				$stmtComp = $pdo->prepare("
                    INSERT INTO comprobantes_cobro (folio_comprobante, paciente_id, atencion_id, servicio_id, monto_cuota, estado_caja)
                    VALUES (:folio, :pid, :aid, :sid, :monto, 'pendiente_caja')
                ");
				$stmtComp->execute([
					':folio' => $folioComp,
					':pid' => $pacienteId,
					':aid' => $atencionId,
					':sid' => $servicioId,
					':monto' => $monto,
				]);

				$pdo->commit();
				$mensaje = 'Consulta cerrada correctamente y ficha de pago emitida para Caja General.';
				$comprobanteEmitido = [
					'folio' => $folioComp,
					'servicio' => $servicio['nombre_servicio'],
					'monto' => $monto,
					'estado_tratamiento' => $estadoTratamiento,
				];
			} catch (Throwable $ex) {
				$pdo->rollBack();
				$error = 'No se pudo cerrar la consulta: ' . $ex->getMessage();
			}
		}
	}
}

$servicios = $pdo->query("SELECT id, clave, nombre_servicio, cuota_recuperacion FROM tabulador_servicios WHERE activo = 1 ORDER BY id ASC")->fetchAll();
?>

<section class="page-header">
	<div>
		<h1 class="page-title">Consola Clínica y Expediente Electrónico (ECE)</h1>
		<p class="page-description">Atención priorizada, historial clínico con un clic, plantillas rápidas, cierre de consulta y emisión de comprobante de cobro.</p>
	</div>
</section>

<?php if ($mensaje !== ''): ?>
	<div class="alert alert-success"><?= e($mensaje) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
	<div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($comprobanteEmitido): ?>
	<div class="card" style="margin-bottom: var(--spacing-lg); border-left: 5px solid var(--color-primary);">
		<div class="card-header">
			<h2 class="card-title">Comprobante de Cobro Digital Emitido (RF-11)</h2>
			<button type="button" class="btn btn-secondary btn-sm no-print" onclick="window.print()">Imprimir comprobante</button>
		</div>
		<p><strong>Folio de comprobante:</strong> <?= e($comprobanteEmitido['folio']) ?></p>
		<p><strong>Servicio del tabulador:</strong> <?= e($comprobanteEmitido['servicio']) ?></p>
		<p><strong>Monto según tabulador institucional:</strong>
			<?= (float)$comprobanteEmitido['monto'] <= 0 ? 'Servicio gratuito ($0.00 MXN)' : '$' . number_format((float)$comprobanteEmitido['monto'], 2) . ' MXN (Cuota de recuperación en Caja General)' ?>
		</p>
		<p><small>Nota: El manejo de efectivo o cobro físico se realiza exclusivamente en la Caja General del DIF.</small></p>
	</div>
<?php endif; ?>

<section class="card">
	<div class="card-header">
		<h2 class="card-title">Pacientes en Cola Priorizada (RF-03 · RF-05)</h2>
	</div>
	<div class="table-responsive">
		<table class="data-table">
			<thead>
				<tr>
					<th>Folio / Hora</th>
					<th>Paciente</th>
					<th>Prioridad</th>
					<th>Consultorio / Motivo</th>
					<th>Alertas / Estado</th>
					<th>Expediente</th>
				</tr>
			</thead>
			<tbody id="colaPriorizadaBody" data-mode="odontologo">
				<tr>
					<td colspan="6">Cargando pacientes en turno...</td>
				</tr>
			</tbody>
		</table>
	</div>
</section>

<!-- Modal de Expediente Clínico y Cierre de Consulta -->
<div class="modal-backdrop" id="modalConsulta" role="dialog" aria-modal="true" aria-labelledby="consultaPacienteTitulo">
	<div class="modal-dialog">
		<div class="modal-header">
			<div>
				<h2 class="card-title" id="consultaPacienteTitulo">Expediente Clínico</h2>
				<small id="consultaAlergias" class="page-description"></small>
			</div>
			<button type="button" class="btn btn-secondary btn-sm" data-close-modal="modalConsulta">✕ Cerrar</button>
		</div>

		<div id="alertaSeguimientoPendiente" class="alert alert-warning" style="display: none;"></div>

		<h3>Historial clínico previo</h3>
		<div id="historialClinicoLista" style="margin-bottom: var(--spacing-lg);"></div>

		<hr style="margin: var(--spacing-md) 0; border: 0; border-top: 1px solid var(--color-border);">

		<h3>Registro y Cierre de Consulta (RF-06 · RF-08)</h3>
		<form method="post" action="">
			<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
			<input type="hidden" name="accion_form" value="cerrar_consulta">
			<input type="hidden" id="consultaTurnoId" name="turno_id" value="">
			<input type="hidden" id="consultaPacienteId" name="paciente_id" value="">

			<div class="form-group">
				<label class="form-label" for="plantillaProcedimiento">Plantilla rápida de procedimiento (RF-06)</label>
				<select class="form-control" id="plantillaProcedimiento">
					<option value="">-- Seleccionar plantilla rápida --</option>
					<option value="limpieza">Limpieza dental</option>
					<option value="exodoncia">Exodoncia</option>
					<option value="obturacion">Obturación con resina</option>
					<option value="diagnostico">Diagnóstico</option>
				</select>
			</div>

			<div class="grid-2">
				<div class="form-group">
					<label class="form-label" for="servicio_id">Servicio (Tabulador DIF)</label>
					<select class="form-control" id="servicio_id" name="servicio_id" required>
						<?php foreach ($servicios as $s): ?>
							<option value="<?= (int)$s['id'] ?>">
								<?= e($s['clave']) ?> — <?= e($s['nombre_servicio']) ?> ($<?= number_format((float)$s['cuota_recuperacion'], 2) ?>)
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="form-group">
					<label class="form-label" for="pieza_dental">Pieza dental / Zona</label>
					<input class="form-control" type="text" id="pieza_dental" name="pieza_dental" value="General">
				</div>
			</div>

			<div class="form-group">
				<label class="form-label" for="procedimientoRealizado">Procedimiento realizado</label>
				<input class="form-control" type="text" id="procedimientoRealizado" name="procedimiento_realizado" required>
			</div>

			<div class="form-group">
				<label class="form-label" for="diagnosticoTexto">Diagnóstico</label>
				<textarea class="form-control" id="diagnosticoTexto" name="diagnostico" rows="2" required></textarea>
			</div>

			<div class="form-group">
				<label class="form-label" for="observacionesTexto">Observaciones clínicas</label>
				<textarea class="form-control" id="observacionesTexto" name="observaciones" rows="2"></textarea>
			</div>

			<div class="grid-2">
				<div class="form-group">
					<label class="form-label" for="estado_tratamiento">Estado del tratamiento</label>
					<select class="form-control" id="estado_tratamiento" name="estado_tratamiento" required>
						<option value="completo">Completo</option>
						<option value="pendiente_sesion">Pendiente de sesión</option>
					</select>
				</div>
				<div class="form-group">
					<label class="form-label" for="fecha_seguimiento">Fecha de seguimiento (si aplica)</label>
					<input class="form-control" type="date" id="fecha_seguimiento" name="fecha_seguimiento">
				</div>
			</div>

			<button type="submit" class="btn btn-success" style="width: 100%;">Finalizar consulta y emitir comprobante</button>
		</form>
	</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>