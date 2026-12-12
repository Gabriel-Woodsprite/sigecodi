<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Pantalla de Turnos | <?= e(APP_NAME) ?></title>
	<link rel="stylesheet" href="<?= e(base_url('assets/css/variables.css')) ?>">
	<link rel="stylesheet" href="<?= e(base_url('assets/css/styles.css')) ?>">
	<style>
		.tv-header {
			background-color: var(--color-primary);
			color: var(--color-text-inverse);
			padding: var(--spacing-lg) 0;
		}

		.tv-title {
			margin: 0;
			font-size: var(--font-size-2xl);
		}

		.tv-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
			gap: var(--spacing-lg);
			margin-top: var(--spacing-lg);
		}

		.tv-card {
			background-color: var(--color-surface);
			border-radius: var(--border-radius-lg);
			padding: var(--spacing-xl);
			text-align: center;
			box-shadow: var(--shadow-md);
			border-left: 8px solid var(--color-info);
		}

		.tv-card--active {
			border-left-color: var(--color-success);
			background-color: var(--color-success-bg);
		}

		.tv-folio {
			font-size: var(--font-size-tv-folio);
			font-weight: 800;
			color: var(--color-primary);
			letter-spacing: 0.04em;
		}

		.tv-room {
			font-size: var(--font-size-xl);
			font-weight: 600;
			margin-top: var(--spacing-sm);
			color: var(--color-text-primary);
		}

		.tv-status {
			margin-top: var(--spacing-md);
			display: inline-block;
			padding: var(--spacing-xs) var(--spacing-lg);
			border-radius: var(--border-radius-pill);
			font-weight: 700;
			font-size: var(--font-size-lg);
			background-color: var(--color-surface);
		}

		.tv-empty {
			background: var(--color-surface);
			padding: var(--spacing-xl);
			border-radius: var(--border-radius-md);
			font-size: var(--font-size-xl);
			text-align: center;
		}
	</style>
</head>

<body data-api-url="<?= e(base_url('backend/api.php')) ?>">
	<header class="tv-header">
		<div class="container header-inner">
			<div class="brand-group">
				<!-- IMAGEN: Logotipo institucional del Sistema DIF para sala de espera -->
				<div class="brand-logo-box">DIF</div>
				<div>
					<h1 class="tv-title">Sala de Espera — Consultorio Dental DIF</h1>
					<p class="brand-subtitle" style="color: #f7ecef;">Seguimiento de turnos en tiempo real</p>
				</div>
			</div>
		</div>
	</header>
	<main class="container main-content">
		<div id="pantallaTurnosGrid" class="tv-grid" aria-live="polite">
			<div class="tv-empty">Cargando turnos...</div>
		</div>
	</main>
	<script src="<?= e(base_url('assets/js/main.js')) ?>"></script>
</body>

</html>