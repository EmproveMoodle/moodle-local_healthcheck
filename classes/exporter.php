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

/**
 * Renders metric families in the Prometheus text exposition format (version 0.0.4).
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class exporter {
    /** @var string Content type of the exposition format. */
    const CONTENT_TYPE = 'text/plain; version=0.0.4; charset=utf-8';

    /**
     * Render metric families. Families with the same name are merged.
     *
     * @param metric[] $metrics
     * @return string
     */
    public static function render(array $metrics): string {
        $merged = [];
        foreach ($metrics as $metric) {
            if (!isset($merged[$metric->name])) {
                $merged[$metric->name] = clone $metric;
            } else {
                $merged[$metric->name]->samples = array_merge($merged[$metric->name]->samples, $metric->samples);
            }
        }
        $out = [];
        foreach ($merged as $metric) {
            $out[] = '# HELP ' . $metric->name . ' ' . self::escape_help($metric->help);
            $out[] = '# TYPE ' . $metric->name . ' ' . $metric->type;
            foreach ($metric->samples as $sample) {
                $out[] = $metric->name . self::render_labels($sample['labels']) . ' ' . self::format_value($sample['value']);
            }
        }
        return implode("\n", $out) . "\n";
    }

    /**
     * Render a label set.
     *
     * @param array $labels
     * @return string
     */
    protected static function render_labels(array $labels): string {
        if (empty($labels)) {
            return '';
        }
        $parts = [];
        foreach ($labels as $name => $value) {
            $parts[] = $name . '="' . self::escape_label((string)$value) . '"';
        }
        return '{' . implode(',', $parts) . '}';
    }

    /**
     * Escape a label value: backslash, double quote and line feed.
     *
     * @param string $value
     * @return string
     */
    public static function escape_label(string $value): string {
        return str_replace(['\\', '"', "\n"], ['\\\\', '\\"', '\\n'], $value);
    }

    /**
     * Escape a HELP text: backslash and line feed.
     *
     * @param string $value
     * @return string
     */
    public static function escape_help(string $value): string {
        return str_replace(['\\', "\n"], ['\\\\', '\\n'], $value);
    }

    /**
     * Format a sample value.
     *
     * @param mixed $value
     * @return string
     */
    public static function format_value($value): string {
        if (is_int($value)) {
            return (string)$value;
        }
        $value = (float)$value;
        if (is_nan($value)) {
            return 'NaN';
        }
        if (is_infinite($value)) {
            return $value > 0 ? '+Inf' : '-Inf';
        }
        if (floor($value) == $value && abs($value) < 1e15) {
            return (string)(int)$value;
        }
        return rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
    }
}
