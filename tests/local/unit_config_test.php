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

declare(strict_types=1);

namespace qtype_confidence\local;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(\qtype_confidence\local\unit_config::class)]
/**
 * Tests for units.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence\local\unit_config
 */
final class unit_config_test extends \basic_testcase {
    /**
     * Units typed by a teacher are read, stored and shown again.
     */
    public function test_round_trip(): void {
        $units = unit_config::parse_text("W = 1\n\n kW=0,001 \nµm");
        $this->assertSame(['W' => 1.0, 'kW' => 0.001, 'µm' => 1.0], $units);
        $config = unit_config::from_json((new unit_config('required', $units))->to_json());
        $this->assertSame('required', $config->mode);
        $this->assertSame($units, $config->units);
        $this->assertSame($units, unit_config::parse_text($config->to_text()));
    }

    /**
     * Lines that make no sense are refused.
     */
    public function test_invalid_lines(): void {
        foreach (['= 1', 'W = 0', 'W = -1', 'W = many', '5 = 1'] as $line) {
            $this->assertNull(unit_config::parse_text($line), $line);
        }
        $this->assertEquals(new unit_config(), unit_config::from_json(null));
    }
}
