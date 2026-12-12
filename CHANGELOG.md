# Changelog

## 1.0.4 — 2026-12-11

- Estilo de código según moodle-cs (sin cambios de funcionamiento):
  - Llamadas multilínea con un argumento por línea y paréntesis de cierre en su propia línea (PSR-12).
  - Se quita `error_log()` (prohibido en Moodle); el fallo de un colector ya se reporta con `debugging()`
    y con la métrica `moodle_healthcheck_collect_errors`.
  - Se quitan los atributos `CoversClass`: Moodle recomienda no usarlos en plugins que soportan versiones
    anteriores a 5.0, y ocultaban el `@covers` de la clase al revisor.

## 1.0.3 — 2026-12-11

- Solo pruebas y estilo (sin cambios de funcionamiento respecto a 1.0.2):
  - `test_manager_isolates_collector_errors` declara el `debugging()` esperado (`assertDebuggingCalled`).
  - Docblocks en todos los métodos de prueba (requisito de moodle-cs con `--max-warnings 0`).

## 1.0.2 — 2026-12-11

- `moodle_scheduled_tasks_overdue` y `moodle_scheduled_tasks_failing` cuentan solo tareas que cron realmente ejecuta:
  se excluyen las de plugins deshabilitados (p. ej. enrol_paypal, repository_dropbox), que Moodle nunca corre y
  aparecían como vencidas para siempre. Hallazgo del piloto en sandbox.emprove.com.mx (20 falsos positivos → 0).

## 1.0.1 — 2026-12-11

- Soporte declarado de Moodle 4.1 LTS a 5.3 LTS (`supported = [401, 503]`).
- CI: matriz de 8 combinaciones (4.1 con PHP 7.4/8.1, 4.5 con 8.1/8.3, 5.1 con 8.2/8.4, 5.3 con 8.3/8.4).
- Pruebas: atributos `CoversClass` de PHPUnit 10+ junto a las anotaciones `@covers`, para PHPUnit 9.6 (4.x),
  11 (5.0–5.1) y 12 (5.2+) sin avisos de obsolescencia.

## 1.0.0 — 2026-12-07

- Esquema v1 aprobado: 23 métricas en 7 grupos (endpoint, plataforma, mantenimiento, cron, tareas, plugins, usuarios y checks).
- Endpoint protegido con allowlist de IP + token Bearer propio (solo hash almacenado).
- Caché MUC por colector y aislamiento de errores.
- CLI `token.php` y `selftest.php`; tarea ad-hoc de autoprueba.
- Privacy API (`null_provider`), PHPUnit y CI con moodle-plugin-ci para 4.1 / 4.5 / 5.1.
