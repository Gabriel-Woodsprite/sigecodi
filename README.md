# SIGECODI — Sistema de Gestión de Consultorio Dental Institucional

Aplicación web Full Stack desarrollada con **HTML5, CSS3, JavaScript (Vanilla JS) y PHP (PDO)** para digitalizar la operación del consultorio dental del **Sistema DIF**.

## Objetivo general
Digitalizar el flujo de atención dental institucional (recepción, fichaje priorizado, expediente clínico electrónico, bloqueos de agenda, comprobantes según tabulador, reportes y KPIs) dentro del horario de atención de 07:00 a 16:00 hrs.

## Tecnologías utilizadas
- **Frontend:** HTML5 semántico, CSS3 (variables personalizadas, diseño responsivo), JavaScript (Vanilla JS y Fetch API).
- **Backend:** PHP 8+ con PDO, sesiones, control de acceso basado en roles (RBAC) y protección CSRF.
- **Base de datos:** MySQL / MariaDB (`database/sigecodi.sql`).

## Características y funcionalidades implementadas
- **Recepción y fichaje:** búsqueda y alta de pacientes evitando duplicados por CURP (`RF-01`), emisión de ficha con folio y marca de tiempo (`RF-02`), cola priorizada (`seguimiento > urgencia > primera vez` - `RF-03`) y captura simplificada en modo campaña (`RF-10`).
- **Pantalla pública de turnos:** vista de sala de espera con folio, consultorio y estado (`RF-04`).
- **Expediente clínico electrónico (ECE):** consulta de historial (`RF-05`), plantillas rápidas de procedimientos (`RF-06`), alertas de seguimiento pendiente (`RF-07`), cierre de consulta (`RF-08`) y emisión de ficha de pago según tabulador (`RF-11`).
- **Administración, KPIs y reportes:** bloqueos de agenda (`RF-09`), reportes periódicos en CSV/impresión PDF (`RF-12`) y tablero de KPIs frente a metas (`RF-13`).

## Estructura de carpetas
Consulta el árbol principal del repositorio (`index.php`, `pantalla-turnos.php`, `assets/`, `includes/`, `pages/`, `backend/`, `database/`).

## Requisitos previos
- PHP 8.0 o superior con extensiones `pdo` y `pdo_mysql`.
- Servidor web local (XAMPP, WAMP o servidor PHP integrado) y MySQL/MariaDB.
- Navegador web moderno (Chrome, Firefox o Edge).

## Instalación y configuración
1. Clona o copia la carpeta del proyecto dentro del directorio raíz de tu servidor web (por ejemplo, `htdocs/sigecodi` en XAMPP).
2. Revisa los parámetros de conexión en `includes/config.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
3. Crea la base de datos e importa `database/sigecodi.sql` en phpMyAdmin o desde consola MySQL:
   ```bash
   mysql -u root -p < database/sigecodi.sql
