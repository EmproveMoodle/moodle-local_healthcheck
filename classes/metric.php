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
 * A Prometheus metric family: name, help, type and its samples.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class metric {
    /** @var string Metric name (validated against the Prometheus naming rules). */
    public $name;
    /** @var string Help text. */
    public $help;
    /** @var string Metric type: gauge or counter. */
    public $type;
    /** @var array[] Samples, each ['labels' => array, 'value' => float|int]. */
    public $samples = [];

    /**
     * Constructor.
     *
     * @param string $name Metric name.
     * @param string $help Help text.
     * @param string $type gauge|counter.
     */
    public function __construct(string $name, string $help, string $type = 'gauge') {
        if (!preg_match('/^[a-zA-Z_:][a-zA-Z0-9_:]*$/', $name)) {
            throw new \coding_exception('Invalid metric name: ' . $name);
        }
        if (!in_array($type, ['gauge', 'counter'], true)) {
            throw new \coding_exception('Invalid metric type: ' . $type);
        }
        $this->name = $name;
        $this->help = $help;
        $this->type = $type;
    }

    /**
     * Add a sample.
     *
     * @param float|int|bool $value Sample value.
     * @param array $labels Label name => value.
     * @return self
     */
    public function add($value, array $labels = []): self {
        foreach (array_keys($labels) as $label) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', (string)$label) || strpos((string)$label, '__') === 0) {
                throw new \coding_exception('Invalid label name: ' . $label);
            }
        }
        $this->samples[] = ['labels' => $labels, 'value' => is_bool($value) ? (int)$value : $value];
        return $this;
    }

    /**
     * Convenience constructor for a single unlabeled sample.
     *
     * @param string $name Metric name.
     * @param string $help Help text.
     * @param float|int|bool $value Value.
     * @return self
     */
    public static function single(string $name, string $help, $value): self {
        return (new self($name, $help))->add($value);
    }
}
