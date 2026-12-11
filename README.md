# local_healthcheck

Plugin Moodle que expone el estado de salud de la instancia en formato de texto Prometheus, para que Prometheus lo lea directamente (sin exporter intermedio). Compatible con Moodle 4.1 LTS, 4.5 LTS, 5.1 y 5.3 LTS (PHP 7.4–8.4). Una sola rama para toda la flota.

## Qué expone (esquema v1, 23 métricas, aprobado el 2026-12-07)

| Grupo | Métricas |
| --- | --- |
| Endpoint | `moodle_healthcheck_info`, `moodle_healthcheck_collect_duration_seconds`, `moodle_healthcheck_collect_errors{collector}` |
| Plataforma | `moodle_info{release,branch}`, `moodle_upgrade_pending` |
| Mantenimiento | `moodle_maintenance_enabled`, `moodle_maintenance_scheduled_timestamp_seconds` |
| Cron | `moodle_cron_last_start_timestamp_seconds`, `moodle_cron_last_interval_seconds`, `moodle_cron_keepalive_enabled` |
| Tareas | `moodle_scheduled_tasks_failing`, `moodle_scheduled_task_faildelay_seconds{task}`, `moodle_scheduled_tasks_overdue`, `moodle_tasks_running{type}`, `moodle_task_running_oldest_start_timestamp_seconds{type}`, `moodle_adhoc_tasks_queued`, `moodle_adhoc_tasks_failing{classname}`, `moodle_adhoc_task_oldest_queued_timestamp_seconds` |
| Plugins | `moodle_plugins_problem{status}`, `moodle_plugin_problem{plugin,status}` |
| Usuarios y checks | `moodle_users{status}`, `moodle_users_accessed{window}`, `moodle_check_result{check,type}` |

Sin datos personales: solo conteos y nombres de componentes. Las series por tarea o plugin aparecen únicamente cuando hay un problema.

## Seguridad

- Endpoint: `/local/healthcheck/metrics.php`. Requiere plugin habilitado, IP en la allowlist y `Authorization: Bearer <token>`. Cualquier fallo responde `403` sin detalle.
- Token propio del plugin (no es un token de webservice): 256 bits aleatorios, solo se guarda su SHA-256, comparación en tiempo constante.
- Sin sesión (`NO_MOODLE_COOKIES`), sin salida de depuración, sin eventos ni registros por petición.
- Defensa en profundidad: además, restringir en Nginx con `allow <IP del monitor>; deny all;`.
- **Clústeres HA detrás de HAProxy:** Moodle debe resolver la IP real del cliente (configuración de `getremoteaddrconf` / `reverseproxyignore` y `real_ip` en Nginx); si no, verá la IP de HAProxy y responderá 403.

## Instalación

En la flota de Emprove, con el instalador del repositorio `emprove-monitoring` (descarga la versión publicada,
verifica su sha256, detecta Nginx o Apache y restringe la URL a la IP del monitor):

```
bash rollout/deploy_healthcheck.sh --moodle-root /var/www/moodle --monitor-ip <IP_MONITOR> \
     --version v1.0.1 --sha256 <huella de rollout/healthcheck.version>
```

A mano:

```
# Moodle 4.x: <moodle>/local/healthcheck   ·   Moodle >= 5.1: <moodle>/public/local/healthcheck
sudo -u www-data php admin/cli/upgrade.php --non-interactive
sudo -u www-data php local/healthcheck/cli/token.php --generate --allow-ips=<IP_MONITOR> --enable
```

Funciona igual en Moodle Workplace (se basa en el mismo código de Moodle LMS).

## Herramientas CLI

| Comando | Uso |
| --- | --- |
| `cli/token.php --status` | Ver si está habilitado, si hay token y la allowlist (nunca muestra el token) |
| `cli/token.php --generate [--quiet]` | Generar/rotar el token; se imprime una sola vez |
| `cli/token.php --allow-ips=a,b --enable` | Ajustar allowlist y habilitar |
| `cli/selftest.php --print` | Imprimir las métricas localmente (sin caché ni autenticación) |
| `cli/selftest.php --queue-failing-task` / `--cleanup` | Simular una tarea ad-hoc fallida para probar métricas y alertas |

## Rendimiento

Cada colector tiene su propia caché MUC: mantenimiento 30 s; plataforma, cron y tareas 60 s; plugins y checks 5 min; usuarios 15 min. Todas las consultas son agregadas (`COUNT`, `MIN`) sobre columnas indexadas.

## Notas de validación en el piloto

- Mantenimiento CLI: Moodle responde 503 antes de cargar el plugin; se detecta con el probe HTTP (`probe_http_status_code == 503`).
- Plugin faltante: Moodle cachea la lista de componentes; tras mover una carpeta en la prueba, ejecutar `php admin/cli/purge_caches.php` para que el estado `missing` aparezca.
- Moodle 5.1: el endpoint y los CLI resuelven `config.php` tanto en `public/` como un nivel arriba.

## Desarrollo

PHPUnit: `vendor/bin/phpunit --testsuite local_healthcheck_testsuite`. CI con `moodle-plugin-ci` (phplint, phpcs, phpdoc, validate, phpunit) en Moodle 4.1 / 4.5 / 5.1 / 5.3, cada uno con su PHP mínima y máxima.

Traducciones: solo se incluye el paquete `en`, como recomienda Moodle HQ; el español se agrega vía AMOS si el plugin se publica.
