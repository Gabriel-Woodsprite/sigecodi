<?php

declare(strict_types=1);
$pageTitle = 'Recepción y Fichaje';
require_once __DIR__ . '/../includes/header.php';
require_role(['recepcion']);

$pdo = get_db();
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!verify_csrf($_POST['csrf_token'] ?? '')) {
		$error = 'Token CSRF inválido.';
	} else {
		$accionForm = (string)($_POST['accion_form'] ?? '');

		if ($accionForm === 'registrar_paciente') {
			$curp = strtoupper(trim((string)($_POST['curp'] ?? '')));
			$nombre = trim((string)($_POST['nombre_completo'] ?? ''));
			$telefono = trim((string)($_POST['telefono'] ?? ''));
			$edad = filter_input(INPUT_POST, 'edad', FILTER_VALIDATE_INT);
			$alergias = trim((string)($_POST['alergias'] ?? 'Ninguna reportada'));

			if (strlen($curp) !== 18 || $nombre === '' || $telefono === '' || !$edad || $edad < 0 || $edad > 120) {
				$error = 'Verifica los datos del paciente: CURP de 18 caracteres, nombre, teléfono y edad válida.';
			} else {
				$stmtCheck = $pdo->prepare("SELECT id, nombre_completo FROM pacientes WHERE curp = :curp LIMIT 1");
				$stmtCheck->execute([':curp' => $curp]);
				$existente = $stmtCheck->fetch();

				if ($existente) {
					$error = 'Ya existe un paciente con esa CURP: ' . $existente['nombre_completo'] . '. Selecciónalo en la búsqueda para emitir ficha.';
				} else {
					$stmtIns = $pdo->prepare("
                        INSERT INTO pacientes (curp, nombre_completo, telefono, edad, alergias)
                        VALUES (:curp, :nombre, :telefono, :edad, :alergias)
                    ");
					$stmtIns->execute([
						':curp' => $curp,
						':nombre' => $nombre,
						':telefono' => $telefono,
						':edad' => $edad,
						':alergias' => $alergias !== '' ? $alergias : 'Ninguna reportada',
					]);
					$mensaje = 'Paciente registrado correctamente sin duplicados.';
				}
			}
		} elseif ($accionForm === 'generar_ficha') {
			$pacienteId = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
			$prioridad = (string)($_POST['tipo_prioridad'] ?? 'primera_vez');
			$consultorio = trim((string)($_POST['consultorio'] ?? 'Consultorio Dental 1'));
			$motivo = trim((string)($_POST['motivo_llegada'] ?? 'Consulta dental'));
			$esCampana = isset($_POST['es_campana']) ? 1 : 0;
			$nombreCampana = trim((string)($_POST['nombre_campana'] ?? ''));

			if (!$pacienteId || !in_array($prioridad, ['seguimiento', 'urgencia', 'primera_vez'], true) || $motivo === '') {
				$error = 'Selecciona un paciente válido y especifica el motivo de llegada.';
			} else {
				$folio = 'FOL-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
				$stmtFicha = $pdo->prepare("
                    INSERT INTO turnos_cola (folio, paciente_id, tipo_prioridad, es_campana, nombre_campana, consultorio, motivo_llegada, estado, hora_llegada)
                    VALUES (:folio, :pid, :prio, :camp, :ncamp, :cons, :motivo, 'en_espera', NOW())
                ");
				$stmtFicha->execute([
					':folio' => $folio,
					':pid' => $pacienteId,
					':prio' => $prioridad,
					':camp' => $esCampana,
					':ncamp' => $esCampana && $nombreCampana !== '' ? $nombreCampana : null,
					':cons' => $consultorio,
					':motivo' => $motivo,
				]);
				$mensaje = 'Ficha digital generada con folio ' . $folio . ' (' . date('Y-m-d H:i:s') . ').';
			}
		} elseif ($accionForm === 'modo_campana') {
			$curp = strtoupper(trim((string)($_POST['campana_curp'] ?? '')));
			$nombre = trim((string)($_POST['campana_nombre'] ?? ''));
			$edad = filter_input(INPUT_POST, 'campana_edad', FILTER_VALIDATE_INT) ?: 10;
			$jornada = trim((string)($_POST['nombre_campana'] ?? 'Jornada Escolar DIF'));

			if (strlen($curp) !== 18 || $nombre === '') {
				$error = 'En modo campaña se requiere CURP de 18 caracteres y nombre del paciente.';
			} else {
				$stmtP = $pdo->prepare("SELECT id FROM pacientes WHERE curp = :curp LIMIT 1");
				$stmtP->execute([':curp' => $curp]);
				$pRow = $stmtP->fetch();

				if ($pRow) {
					$pid = (int)$pRow['id'];
				} else {
					$stmtNew = $pdo->prepare("
                        INSERT INTO pacientes (curp, nombre_completo, telefono, edad, alergias)
                        VALUES (:curp, :nombre, '0000000000', :edad, 'Pendiente de validar en consultorio')
                    ");
					$stmtNew->execute([':curp' => $curp, ':nombre' => $nombre, ':edad' => $edad]);
					$pid = (int)$pdo->lastInsertId();
				}

				$folio = 'CMP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
				$stmtTurn = $pdo->prepare("
                    INSERT INTO turnos_cola (folio, paciente_id, tipo_prioridad, es_campana, nombre_campana, consultorio, motivo_llegada, estado, hora_llegada)
                    VALUES (:folio, :pid, 'primera_vez', 1, :jornada, 'Unidad Móvil / Campaña', 'Revisión preventiva en campaña', 'en_espera', NOW())
                ");
				$stmtTurn->execute([':folio' => $folio, ':pid' => $pid, ':jornada' => $jornada]);
				$mensaje = 'Registro de campaña vinculado a CURP ' . $curp . ' con folio ' . $folio . '.';
			}
		}
	}
}

$pacientesLista = $pdo->query("SELECT id, curp, nombre_completo FROM pacientes ORDER BY nombre_completo ASC")->fetchAll();
?>

<section class="page-header">
	<div>
		<h1 class="page-title">Recepción y Fichaje Digital</h1>
		<p class="page-description">Búsqueda y alta de pacientes, emisión de ficha con folio y cola ordenada por prioridad (seguimiento &gt; urgencia &gt; primera vez).</p>
	</div>
</section>

<?php if ($mensaje !== ''): ?>
	<div class="alert alert-success"><?= e($mensaje) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
	<div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="margin-bottom: var(--spacing-lg);">
	<div class="card-header">
		<h2 class="card-title">Búsqueda Rápida de Pacientes (RF-01)</h2>
	</div>
	<div class="form-group" style="margin-bottom: 0;">
		<label class="form-label" for="buscarPacienteInput">Buscar por CURP, nombre completo o folio</label>
		<input class="form-control" type="search" id="buscarPacienteInput" placeholder="Escribe al menos 2 caracteres...">
	</div>
	<div id="resultadosBusquedaPaciente" style="margin-top: var(--spacing-md);"></div>
</div>

<div class="grid-2" style="margin-bottom: var(--spacing-lg);">
	<section class="card">
		<div class="card-header">
			<h2 class="card-title">Alta de Paciente Nuevo (RF-01)</h2>
		</div>
		<form method="post" action="">
			<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
			<input type="hidden" name="accion_form" value="registrar_paciente">

			<div class="form-group">
				<label class="form-label" for="curp">CURP (18 caracteres)</label>
				<input class="form-control" type="text" id="curp" name="curp" maxlength="18" required>
			</div>
			<div class="form-group">
				<label class="form-label" for="nombre_completo">Nombre completo</label>
				<input class="form-control" type="text" id="nombre_completo" name="nombre_completo" required>
			</div>
			<div class="grid-2">
				<div class="form-group">
					<label class="form-label" for="edad">Edad</label>
					<input class="form-control" type="number" id="edad" name="edad" min="0" max="120" required>
				</div>
				<div class="form-group">
					<label class="form-label" for="telefono">Teléfono</label>
					<input class="form-control" type="text" id="telefono" name="telefono" required>
				</div>
			</div>
			<div class="form-group">
				<label class="form-label" for="alergias">Alergias relevantes</label>
				<input class="form-control" type="text" id="alergias" name="alergias" value="Ninguna reportada">
			</div>
			<button type="submit" class="btn btn-primary">Guardar paciente</button>
		</form>
	</section>

	<section class="card">
		<div class="card-header">
			<h2 class="card-title">Generar Ficha Digital (RF-02)</h2>
		</div>
		<form method="post" action="">
			<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
			<input type="hidden" name="accion_form" value="generar_ficha">

			<div class="form-group">
				<label class="form-label" for="fichaPacienteId">Paciente registrado</label>
				<select class="form-control" id="fichaPacienteId" name="paciente_id" required>
					<option value="">-- Selecciona un paciente --</option>
					<?php foreach ($pacientesLista as $pl): ?>
						<option value="<?= (int)$pl['id'] ?>"><?= e($pl['nombre_completo']) ?> (<?= e($pl['curp']) ?>)</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="form-group">
				<label class="form-label" for="tipo_prioridad">Tipo de atención / Prioridad (RF-03)</label>
				<select class="form-control" id="tipo_prioridad" name="tipo_prioridad" required>
					<option value="seguimiento">Seguimiento (Prioridad 1)</option>
					<option value="urgencia">Urgencia médica (Prioridad 2)</option>
					<option value="primera_vez" selected>Primera vez (Prioridad 3)</option>
				</select>
			</div>

			<div class="form-group">
				<label class="form-label" for="consultorio">Consultorio</label>
				<input class="form-control" type="text" id="consultorio" name="consultorio" value="Consultorio Dental 1" required>
			</div>

			<div class="form-group">
				<label class="form-label" for="motivo_llegada">Motivo de llegada</label>
				<input class="form-control" type="text" id="motivo_llegada" name="motivo_llegada" required>
			</div>

			<button type="submit" class="btn btn-success">Emitir folio y agregar a cola</button>
		</form>
	</section>
</div>

<section class="card" style="margin-bottom: var(--spacing-lg);">
	<div class="card-header">
		<h2 class="card-title">Captura Simplificada — Modo Campaña Externa (RF-10)</h2>
	</div>
	<form method="post" action="" class="grid-4">
		<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
		<input type="hidden" name="accion_form" value="modo_campana">

		<div class="form-group">
			<label class="form-label" for="campana_curp">CURP</label>
			<input class="form-control" type="text" id="campana_curp" name="campana_curp" maxlength="18" required>
		</div>
		<div class="form-group">
			<label class="form-label" for="campana_nombre">Nombre completo</label>
			<input class="form-control" type="text" id="campana_nombre" name="campana_nombre" required>
		</div>
		<div class="form-group">
			<label class="form-label" for="nombre_campana">Jornada / Escuela</label>
			<input class="form-control" type="text" id="nombre_campana" name="nombre_campana" value="Campaña Salud Bucal Escolar">
		</div>
		<div class="form-group" style="display: flex; align-items: flex-end;">
			<button type="submit" class="btn btn-secondary" style="width: 100%;">Registrar en campaña</button>
		</div>
	</form>
</section>

<section class="card">
	<div class="card-header">
		<h2 class="card-title">Cola de Espera Activa Priorizada (RF-03)</h2>
		<span class="badge badge-seguimiento">Actualización automática</span>
	</div>
	<div class="table-responsive">
		<table class="data-table">
			<thead>
				<tr>
					<th>Folio / Hora</th>
					<th>Paciente</th>
					<th>Prioridad</th>
					<th>Consultorio / Motivo</th>
					<th>Seguimiento / Estado</th>
					<th>Acciones</th>
				</tr>
			</thead>
			<tbody id="colaPriorizadaBody" data-mode="recepcion">
				<tr>
					<td colspan="6">Cargando cola de espera...</td>
				</tr>
			</tbody>
		</table>
	</div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>