<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';

if (current_user()) {
	header('Location: ' . base_url('index.php'));
	exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!verify_csrf($_POST['csrf_token'] ?? '')) {
		$error = 'Token de seguridad inválido.';
	} else {
		$usuario = trim((string)($_POST['usuario'] ?? ''));
		$password = (string)($_POST['password'] ?? '');

		$stmt = get_db()->prepare("
            SELECT id, nombre_completo, usuario, password_hash, rol, consultorio
            FROM usuarios
            WHERE usuario = :usuario AND activo = 1
            LIMIT 1
        ");
		$stmt->execute([':usuario' => $usuario]);
		$userRow = $stmt->fetch();

		if ($userRow && password_verify($password, $userRow['password_hash'])) {
			session_regenerate_id(true);
			$_SESSION['user'] = [
				'id' => (int)$userRow['id'],
				'nombre_completo' => $userRow['nombre_completo'],
				'usuario' => $userRow['usuario'],
				'rol' => $userRow['rol'],
				'consultorio' => $userRow['consultorio'],
			];

			$destino = match ($userRow['rol']) {
				'recepcion' => 'pages/recepcion.php',
				'odontologo' => 'pages/odontologia.php',
				'administrador' => 'pages/administracion.php',
				'caja' => 'pages/caja.php',
				default => 'index.php',
			};
			header('Location: ' . base_url($destino));
			exit;
		} else {
			$error = 'Usuario o contraseña incorrectos.';
		}
	}
}

$pageTitle = 'Iniciar sesión';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 480px; margin: 0 auto;">
	<div class="card-header">
		<h1 class="card-title">Acceso Institucional (RBAC)</h1>
	</div>

	<?php if ($error !== ''): ?>
		<div class="alert alert-error"><?= e($error) ?></div>
	<?php endif; ?>

	<form method="post" action="">
		<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
		<div class="form-group">
			<label class="form-label" for="usuario">Usuario</label>
			<input class="form-control" type="text" id="usuario" name="usuario" required autocomplete="username">
		</div>
		<div class="form-group">
			<label class="form-label" for="password">Contraseña</label>
			<input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
		</div>
		<button type="submit" class="btn btn-primary" style="width: 100%;">Entrar</button>
	</form>

	<hr style="margin: 1.25rem 0; border: 0; border-top: 1px solid var(--color-border);">
	<p class="page-description" style="font-size: var(--font-size-xs);">
		<strong>Usuarios semilla (clave: <code>password</code>):</strong><br>
		Recepción: <code>recepcion</code> · Odontología: <code>odonto1</code> · Admin: <code>admin</code> · Caja: <code>caja</code>
	</p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>