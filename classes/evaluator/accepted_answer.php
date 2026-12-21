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

/**
 * An answer the teacher entered, with its credit and feedback.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class accepted_answer {
    /**
     * Constructor.
     *
     * @param int $id Row id.
     * @param int $blankno Input the answer belongs to, 1 or 2.
     * @param string $answer Text, number or pattern.
     * @param float $fraction Credit from 0 to 1.
     * @param string $feedback Feedback text.
     * @param int $feedbackformat Feedback format.
     */
    public function __construct(
        /** @var int Row id. */
        public readonly int $id,
        /** @var int Input the answer belongs to. */
        public readonly int $blankno,
        /** @var string Text, number or pattern. */
        public readonly string $answer,
        /** @var float Credit from 0 to 1. */
        public readonly float $fraction,
        /** @var string Feedback text. */
        public readonly string $feedback = '',
        /** @var int Feedback format. */
        public readonly int $feedbackformat = 1,
    ) {
    }

    /**
     * Builds the object from a database row or an imported row.
     *
     * @param \stdClass $row Row.
     * @return self
     */
    public static function from_record(\stdClass $row): self {
        return new self(
            (int)($row->id ?? 0),
            (int)($row->blankno ?? 1),
            (string)$row->answer,
            (float)$row->fraction,
            (string)($row->feedback ?? ''),
            (int)($row->feedbackformat ?? FORMAT_HTML),
        );
    }
}
