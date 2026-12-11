# Changelog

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
