<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_healthcheck;

use local_healthcheck\collector\base;

/**
 * Runs the collectors with per-collector caching and error isolation, and adds group 1 metrics.
 *
 * A failing collector never breaks the response: it is reported in moodle_healthcheck_collect_errors
 * and its last good result (if any) is served instead.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class collector_manager {
    /** @var base[] */
    protected $collectors;
    /** @var bool */
    protected $usecache;

    /**
     * Constructor.
     *
     * @param base[]|null $collectors Collectors to run (default: the full v1 schema).
     * @param bool $usecache Use the MUC cache.
     */
    public function __construct(?array $collectors = null, bool $usecache = true) {
        $this->collectors = $collectors ?? self::default_collectors();
        $this->usecache = $usecache;
    }

    /**
     * The collectors of the approved v1 schema, in output order.
     *
     * @return base[]
     */
    public static function default_collectors(): array {
        return [
            new collector\platform(),
            new collector\maintenance(),
            new collector\cron(),
            new collector\tasks(),
            new collector\plugins(),
            new collector\checks(),
            new collector\users(),
        ];
    }

    /**
     * Collect every metric family.
     *
     * @return metric[]
     */
    public function collect(): array {
        $start = microtime(true);
        $cache = $this->usecache ? \cache::make('local_healthcheck', 'collectors') : null;
        $metrics = [];
        $errors = new metric('moodle_healthcheck_collect_errors',
            '1 if the collector failed on its last run (its previous result is served if available).');

        foreach ($this->collectors as $collector) {
            $name = $collector->get_name();
            $cached = $cache ? $cache->get($name) : false;
            if ($cached && (time() - $cached['time']) < $collector->get_ttl()) {
                $metrics = array_merge($metrics, $cached['metrics']);
                $errors->add((int)$cached['error'], ['collector' => $name]);
                continue;
            }
            try {
                $result = $collector->collect();
                $failed = 0;
            } catch (\Throwable $e) {
                debugging('local_healthcheck collector ' . $name . ' failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
                error_log('local_healthcheck collector ' . $name . ' failed: ' . $e->getMessage());
                $result = $cached ? $cached['metrics'] : [];
                $failed = 1;
            }
            if ($cache) {
                $cache->set($name, ['time' => time(), 'metrics' => $result, 'error' => $failed]);
            }
            $metrics = array_merge($metrics, $result);
            $errors->add($failed, ['collector' => $name]);
        }

        $plugin = new \stdClass();
        require(__DIR__ . '/../version.php');
        $info = (new metric('moodle_healthcheck_info', 'local_healthcheck version (value is always 1).'))
            ->add(1, ['plugin_version' => $plugin->release]);
        $duration = metric::single('moodle_healthcheck_collect_duration_seconds',
            'Seconds spent producing this response.', round(microtime(true) - $start, 6));

        return array_merge([$info, $duration, $errors], $metrics);
    }

    /**
     * Collect and render in the Prometheus text format.
     *
     * @return string
     */
    public function render(): string {
        return exporter::render($this->collect());
    }
}
