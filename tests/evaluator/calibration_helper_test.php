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

namespace qtype_confidence\evaluator;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(\qtype_confidence\evaluator\calibration_helper::class)]
/**
 * Tests for the calibration groups.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence\evaluator\calibration_helper
 */
final class calibration_helper_test extends \basic_testcase {
    /**
     * Confidence and correctness decide the group.
     */
    public function test_classify(): void {
        $this->assertSame('mastery', calibration_helper::classify(1.0, 1.0));
        $this->assertSame('mastery', calibration_helper::classify(0.5, 0.5));
        $this->assertSame('blindspot', calibration_helper::classify(0.0, 0.67));
        $this->assertSame('hesitant', calibration_helper::classify(1.0, 0.33));
        $this->assertSame('aware', calibration_helper::classify(0.4, 0.2));
        $this->assertTrue(calibration_helper::is_right('hesitant'));
        $this->assertFalse(calibration_helper::is_right('blindspot'));
    }
}
