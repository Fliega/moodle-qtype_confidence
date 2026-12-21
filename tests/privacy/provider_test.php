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

namespace qtype_confidence\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(\qtype_confidence\privacy\provider::class)]
/**
 * Tests for the privacy provider.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Preferences of the author are described and exported.
     */
    public function test_preferences(): void {
        global $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $collection = provider::get_metadata(new collection('qtype_confidence'));
        $this->assertCount(count(provider::PREFERENCES), $collection->get_collection());

        $form = (object)['defaultmark' => 2, 'penalty' => 0.5, 'answermode' => 'regex', 'preset' => 'safety'];
        \question_bank::get_qtype('confidence')->save_defaults_for_new_questions($form);
        provider::export_user_preferences((int)$USER->id);
        $exported = writer::with_context(\context_system::instance())->get_user_preferences('qtype_confidence');
        $this->assertSame('regex', $exported->answermode->value);
        $this->assertSame('safety', $exported->preset->value);
        $this->assertObjectNotHasProperty('floormode', $exported);
    }
}
