<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$pdo = get_db();

try {
	if ($action === 'pantalla_turnos') {
		$stmt = $pdo->query("
            SELECT t.folio, t.consultorio, t.estado, t.tipo_prioridad, t.hora_llegada
            FROM turnos_cola t
            WHERE DATE(t.hora_llegada) = CURDATE()
              AND t.estado IN ('en_atencion', 'en_espera')
            ORDER BY
                CASE t.estado WHEN 'en_atencion' THEN 0 ELSE 1 END,
                CASE t.tipo_prioridad
                    WHEN 'seguimiento' THEN 1
                    WHEN 'urgencia' THEN 2
                    WHEN 'primera_vez' THEN 3
                    ELSE 4
                END,
                t.hora_llegada ASC
            LIMIT 12
        ");
		echo json_encode(['ok' => true, 'turnos' => $stmt->fetchAll()]);
		exit;
	}

	if ($action === 'buscar_paciente') {
		$q = trim((string)($_GET['q'] ?? ''));
		if ($q === '') {
			echo json_encode(['ok' => true, 'pacientes' => []]);
			exit;
		}
		$like = '%' . $q . '%';
		$stmt = $pdo->prepare("
            SELECT DISTINCT p.id, p.curp, p.nombre_completo, p.telefono, p.edad, p.alergias,
                   (SELECT t.folio FROM turnos_cola t WHERE t.paciente_id = p.id ORDER BY t.id DESC LIMIT 1) AS ultimo_folio
            FROM pacientes p
            LEFT JOIN turnos_cola t ON t.paciente_id = p.id
            WHERE p.curp LIKE :q1 OR p.nombre_completo LIKE :q2 OR t.folio LIKE :q3
            ORDER BY p.nombre_completo ASC
            LIMIT 15
        ");
		$stmt->execute([':q1' => $like, ':q2' => $like, ':q3' => $like]);
		echo json_encode(['ok' => true, 'pacientes' => $stmt->fetchAll()]);
		exit;
	}

	if ($action === 'cola_priorizada') {
		$stmt = $pdo->query("
            SELECT t.id, t.folio, t.tipo_prioridad, t.es_campana, t.nombre_campana,
                   t.consultorio, t.motivo_llegada, t.estado, t.hora_llegada,
                   p.id AS paciente_id, p.curp, p.nombre_completo, p.edad, p.alergias,
                   (SELECT COUNT(*) FROM expedientes_atenciones e
                     WHERE e.paciente_id = p.id AND e.estado_tratamiento = 'pendiente_sesion') AS pendientes_count
            FROM turnos_cola t
            INNER JOIN pacientes p ON p.id = t.paciente_id
            WHERE DATE(t.hora_llegada) = CURDATE()
              AND t.estado IN ('en_espera', 'en_atencion')
            ORDER BY
                CASE t.tipo_prioridad
                    WHEN 'seguimiento' THEN 1
                    WHEN 'urgencia' THEN 2
                    WHEN 'primera_vez' THEN 3
                    ELSE 4
                END,
                t.hora_llegada ASC
        ");
		echo json_encode(['ok' => true, 'cola' => $stmt->fetchAll()]);
		exit;
	}

	if ($action === 'historial_paciente') {
		$pacienteId = filter_input(INPUT_GET, 'paciente_id', FILTER_VALIDATE_INT);
		if (!$pacienteId) {
			http_response_code(400);
			echo json_encode(['ok' => false, 'error' => 'ID de paciente inválido']);
			exit;
		}
		$stmtP = $pdo->prepare("SELECT * FROM pacientes WHERE id = :id");
		$stmtP->execute([':id' => $pacienteId]);
		$paciente = $stmtP->fetch();

		$stmtH = $pdo->prepare("
            SELECT e.*, s.nombre_servicio, u.nombre_completo AS odontologo_nombre
            FROM expedientes_atenciones e
            INNER JOIN tabulador_servicios s ON s.id = e.servicio_id
            INNER JOIN usuarios u ON u.id = e.odontologo_id
            WHERE e.paciente_id = :pid
            ORDER BY e.creado_en DESC
        ");
		$stmtH->execute([':pid' => $pacienteId]);
		$historial = $stmtH->fetchAll();

		$pendientes = array_values(array_filter($historial, fn($row) => $row['estado_tratamiento'] === 'pendiente_sesion'));

		echo json_encode([
			'ok' => true,
			'paciente' => $paciente,
			'historial' => $historial,
			'tiene_pendientes' => count($pendientes) > 0,
			'pendientes' => $pendientes
		]);
		exit;
	}

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$user = current_user();
		if (!$user) {
			http_response_code(401);
			echo json_encode(['ok' => false, 'error' => 'Sesión no iniciada']);
			exit;
		}
		if (!verify_csrf($_POST['csrf_token'] ?? '')) {
			http_response_code(403);
			echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);
			exit;
		}

		if ($action === 'actualizar_turno') {
			if (!in_array($user['rol'], ['recepcion', 'odontologo'], true)) {
				http_response_code(403);
				echo json_encode(['ok' => false, 'error' => 'Sin permiso para actualizar turno']);
				exit;
			}
			$turnoId = filter_input(INPUT_POST, 'turno_id', FILTER_VALIDATE_INT);
			$nuevoEstado = (string)($_POST['estado'] ?? '');
			if (!$turnoId || !in_array($nuevoEstado, ['en_atencion', 'ausente', 'en_espera'], true)) {
				http_response_code(400);
				echo json_encode(['ok' => false, 'error' => 'Datos de turno inválidos']);
				exit;
			}

			$sql = "UPDATE turnos_cola SET estado = :estado, odontologo_id = :odonto";
			$params = [
				':estado' => $nuevoEstado,
				':odonto' => $user['rol'] === 'odontologo' ? $user['id'] : null,
				':id' => $turnoId
			];
			if ($nuevoEstado === 'en_atencion') {
				$sql .= ", hora_inicio_atencion = COALESCE(hora_inicio_atencion, NOW())";
			}
			$sql .= " WHERE id = :id";

			$stmt = $pdo->prepare($sql);
			$stmt->execute($params);
			echo json_encode(['ok' => true, 'mensaje' => 'Estado del turno actualizado']);
			exit;
		}

		if ($action === 'validar_comprobante') {
			if ($user['rol'] !== 'caja') {
				http_response_code(403);
				echo json_encode(['ok' => false, 'error' => 'Solo Caja General puede validar comprobantes']);
				exit;
			}
			$compId = filter_input(INPUT_POST, 'comprobante_id', FILTER_VALIDATE_INT);
			if (!$compId) {
				http_response_code(400);
				echo json_encode(['ok' => false, 'error' => 'Comprobante inválido']);
				exit;
			}
			$stmt = $pdo->prepare("
                UPDATE comprobantes_cobro
                SET estado_caja = 'validado_caja', validado_en = NOW(), validado_por = :uid
                WHERE id = :id
            ");
			$stmt->execute([':uid' => $user['id'], ':id' => $compId]);
			echo json_encode(['ok' => true, 'mensaje' => 'Comprobante registrado como validado en Caja General']);
			exit;
		}
	}

	http_response_code(400);
	echo json_encode(['ok' => false, 'error' => 'Acción no reconocida']);
} catch (Throwable $e) {
	http_response_code(500);
	echo json_encode(['ok' => false, 'error' => 'Error interno del servidor']);
}
