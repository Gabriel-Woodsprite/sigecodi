<?php

declare(strict_types=1);

date_default_timezone_set('America/Mexico_City');

if (session_status() === PHP_SESSION_NONE) {
	session_set_cookie_params([
		'lifetime' => 0,
		'path' => '/',
		'httponly' => true,
		'samesite' => 'Lax'
	]);
	session_start();
}

define('APP_NAME', 'SIGECODI');
define('APP_SUBTITLE', 'Sistema de Gestión de Consultorio Dental Institucional — Sistema DIF');
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'sigecodi_db');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_CHARSET', 'utf8mb4');

/**
 * Calcula la ruta base relativa según el archivo actual
 */
function base_url(string $path = ''): string {
	$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
	if (str_ends_with($scriptDir, '/pages') || str_ends_with($scriptDir, '/backend')) {
		$root = dirname($scriptDir);
	} else {
		$root = $scriptDir;
	}
	$root = ($root === '/' || $root === '\\' || $root === '.') ? '' : rtrim($root, '/');
	$cleanPath = ltrim($path, '/');
	return ($root === '' ? '' : $root) . '/' . $cleanPath;
}

function get_db(): PDO {
	static $pdo = null;
	if ($pdo instanceof PDO) {
		return $pdo;
	}
	$dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
	$options = [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false,
	];
	$pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
	return $pdo;
}

function e(?string $value): string {
	return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
	if (empty($_SESSION['csrf_token']) || empty($token)) {
		return false;
	}
	return hash_equals($_SESSION['csrf_token'], $token);
}

function current_user(): ?array {
	return $_SESSION['user'] ?? null;
}

function require_role(array $allowedRoles): void {
	$user = current_user();
	if (!$user) {
		header('Location: ' . base_url('pages/login.php'));
		exit;
	}
	if (!in_array($user['rol'], $allowedRoles, true)) {
		http_response_code(403);
		echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Acceso denegado</title></head><body>';
		echo '<h2>Acceso denegado (RBAC)</h2><p>Tu rol no tiene permisos para acceder a este módulo.</p>';
		echo '<a href="' . e(base_url('index.php')) . '">Volver al inicio</a></body></html>';
		exit;
	}
}

function prioridad_label(string $tipo): string {
	return match ($tipo) {
		'seguimiento' => 'Seguimiento (Prioridad 1)',
		'urgencia' => 'Urgencia Médica (Prioridad 2)',
		'primera_vez' => 'Primera Vez (Prioridad 3)',
		default => $tipo,
	};
}
