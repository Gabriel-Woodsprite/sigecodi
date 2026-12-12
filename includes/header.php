<?php

declare(strict_types=1);
require_once __DIR__ . '/config.php';

$user = current_user();
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
	<link rel="stylesheet" href="<?= e(base_url('assets/css/variables.css')) ?>">
	<link rel="stylesheet" href="<?= e(base_url('assets/css/styles.css')) ?>">
	<link rel="stylesheet" href="<?= e(base_url('assets/css/components.css')) ?>">
	<link rel="stylesheet" href="<?= e(base_url('assets/css/responsive.css')) ?>">
</head>

<body data-api-url="<?= e(base_url('backend/api.php')) ?>" data-csrf="<?= e(csrf_token()) ?>">
	<header class="site-header">
		<div class="container header-inner">
			<div class="brand-group">
				<!-- IMAGEN: Logotipo institucional del Sistema DIF (180x56 px recomendado) -->
				<div class="brand-logo-box" aria-hidden="true">DIF</div>
				<div>
					<p class="brand-title"><?= e(APP_NAME) ?></p>
					<p class="brand-subtitle"><?= e(APP_SUBTITLE) ?></p>
				</div>
			</div>

			<button type="button" class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="navMenu">
				<!-- ICONO: Menú de navegación móvil -->
				☰ Menú
			</button>

			<nav class="nav-menu" id="navMenu" aria-label="Navegación principal">
				<a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="<?= e(base_url('index.php')) ?>">Inicio</a>
				<a class="nav-link <?= $currentPage === 'pantalla-turnos.php' ? 'active' : '' ?>" href="<?= e(base_url('pantalla-turnos.php')) ?>" target="_blank">Pantalla Turnos</a>

				<?php if ($user): ?>
					<?php if ($user['rol'] === 'recepcion'): ?>
						<a class="nav-link <?= $currentPage === 'recepcion.php' ? 'active' : '' ?>" href="<?= e(base_url('pages/recepcion.php')) ?>">Recepción</a>
					<?php endif; ?>
					<?php if ($user['rol'] === 'odontologo'): ?>
						<a class="nav-link <?= $currentPage === 'odontologia.php' ? 'active' : '' ?>" href="<?= e(base_url('pages/odontologia.php')) ?>">Odontología</a>
					<?php endif; ?>
					<?php if ($user['rol'] === 'administrador'): ?>
						<a class="nav-link <?= $currentPage === 'administracion.php' ? 'active' : '' ?>" href="<?= e(base_url('pages/administracion.php')) ?>">Administración y KPIs</a>
					<?php endif; ?>
					<?php if ($user['rol'] === 'caja'): ?>
						<a class="nav-link <?= $currentPage === 'caja.php' ? 'active' : '' ?>" href="<?= e(base_url('pages/caja.php')) ?>">Caja General</a>
					<?php endif; ?>
					<span class="badge badge-seguimiento"><?= e($user['nombre_completo']) ?> (<?= e($user['rol']) ?>)</span>
					<a class="btn btn-secondary btn-sm" href="<?= e(base_url('pages/logout.php')) ?>">Cerrar sesión</a>
				<?php else: ?>
					<a class="btn btn-primary btn-sm" href="<?= e(base_url('pages/login.php')) ?>">Iniciar sesión</a>
				<?php endif; ?>
			</nav>
		</div>
	</header>
	<main class="main-content">
		<div class="container">