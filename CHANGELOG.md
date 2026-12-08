# Changelog

## 1.0.0 — 2026-12-07

- Esquema v1 aprobado: 23 métricas en 7 grupos (endpoint, plataforma, mantenimiento, cron, tareas, plugins, usuarios y checks).
- Endpoint protegido con allowlist de IP + token Bearer propio (solo hash almacenado).
- Caché MUC por colector y aislamiento de errores.
- CLI `token.php` y `selftest.php`; tarea ad-hoc de autoprueba.
- Privacy API (`null_provider`), PHPUnit y CI con moodle-plugin-ci para 4.1 / 4.5 / 5.1.
