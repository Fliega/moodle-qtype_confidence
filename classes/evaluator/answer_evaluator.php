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

use qtype_confidence\local\unit_config;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/shortanswer/question.php');
require_once($CFG->dirroot . '/question/type/numerical/questiontype.php');

/**
 * Checks responses against the accepted answers of a question.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class answer_evaluator {
    /** @var string Text with * as wildcard. */
    public const TEXT = 'text';

    /** @var string Number with tolerance and optional unit. */
    public const NUMERICAL = 'numerical';

    /** @var string Regular expression. */
    public const REGEX = 'regex';

    /** @var string Two text inputs that share one confidence choice. */
    public const MULTIBLANK = 'multiblank';

    /** @var string[] All answer modes. */
    public const MODES = [self::TEXT, self::NUMERICAL, self::REGEX, self::MULTIBLANK];

    /** @var string Answer that matches everything. */
    private const ANYTHING = '*';

    /** @var int Longest response checked against patterns. */
    private const MAX_LENGTH = 5000;

    /**
     * Constructor.
     *
     * @param string $mode Answer mode.
     * @param accepted_answer[] $answers Accepted answers in the order they are tried.
     * @param bool $usecase Whether upper and lower case matter.
     * @param float $tolerance Accepted distance from the right number.
     * @param unit_config $units Accepted units.
     */
    public function __construct(
        /** @var string Answer mode. */
        private readonly string $mode,
        /** @var accepted_answer[] Accepted answers. */
        private readonly array $answers,
        /** @var bool Whether upper and lower case matter. */
        private readonly bool $usecase,
        /** @var float Accepted distance from the right number. */
        private readonly float $tolerance,
        /** @var unit_config Accepted units. */
        private readonly unit_config $units,
    ) {
    }

    /**
     * Checks a response.
     *
     * @param array $texts Response text per input.
     * @return evaluation
     */
    public function evaluate(array $texts): evaluation {
        $matches = [];
        foreach ($texts as $blankno => $text) {
            $matches[$blankno] = $this->find_match(trim($text), $blankno);
        }
        return new evaluation($matches);
    }

    /**
     * First accepted answer that matches the text of an input.
     *
     * @param string $text Trimmed response text.
     * @param int $blankno Input number.
     * @return accepted_answer|null
     */
    private function find_match(string $text, int $blankno): ?accepted_answer {
        if ($text === '' || \core_text::strlen($text) > self::MAX_LENGTH) {
            return null;
        }
        foreach ($this->answers as $answer) {
            if ($answer->blankno === $blankno && $this->matches($text, $answer->answer)) {
                return $answer;
            }
        }
        return null;
    }

    /**
     * Whether a text matches an accepted answer.
     *
     * @param string $text Trimmed response text.
     * @param string $answer Accepted answer.
     * @return bool
     */
    private function matches(string $text, string $answer): bool {
        if ($answer === self::ANYTHING) {
            return true;
        }
        return match ($this->mode) {
            self::NUMERICAL => $this->matches_number($text, $answer),
            self::REGEX => self::is_valid_pattern($answer) && @preg_match(self::build_regex($answer, $this->usecase), $text) === 1,
            default => (bool)\qtype_shortanswer_question::compare_string_with_wildcard($text, $answer, !$this->usecase),
        };
    }

    /**
     * Whether a number, with its unit if there is one, is close enough to the accepted number.
     *
     * @param string $text Response text.
     * @param string $answer Accepted number in the base unit.
     * @return bool
     */
    private function matches_number(string $text, string $answer): bool {
        $value = $this->read_number($text);
        if ($value === null || !is_numeric($answer)) {
            return false;
        }
        $expected = (float)$answer;
        // Binary fractions are not exact: 9.82 has to be within 0.01 of 9.81.
        $rounding = max(abs($expected), abs($value), $this->tolerance) * 1e-12;
        return abs($value - $expected) <= $this->tolerance + $rounding;
    }

    /**
     * Reads a response as a number in the base unit.
     *
     * @param string $text Response text.
     * @return float|null Null when it is not a number or the unit is not accepted.
     */
    private function read_number(string $text): ?float {
        $known = $this->units->mode === unit_config::NONE ? [] : $this->units->comparable_units();
        $processor = new \qtype_numerical_answer_processor($known);
        [$value, $unit, $factor] = $processor->apply_units(unit_config::comparable($text));
        if ($value === null) {
            return null;
        }
        if ($unit === '') {
            $factor = $this->units->mode === unit_config::REQUIRED ? null : 1;
        }
        if ($factor === null || !is_finite($value * $factor)) {
            return null;
        }
        return (float)($value * $factor);
    }

    /**
     * Whether the text of a student is a number that can only be read in one way. Other modes take any text.
     *
     * @param string $text Text of the input.
     * @return bool
     */
    public function is_readable(string $text): bool {
        if ($this->mode !== self::NUMERICAL || $text === '') {
            return true;
        }
        [$value] = (new \qtype_numerical_answer_processor([]))->apply_units(unit_config::comparable($text));
        if ($value === null || !is_finite((float)$value)) {
            return false;
        }
        // As in the numerical question type, a separator between thousands is refused instead of guessed.
        return !str_contains($text, ',') || (self::decimal_sign() === ',' && !str_contains($text, '.'));
    }

    /**
     * Decimal sign of the current language.
     *
     * @return string
     */
    public static function decimal_sign(): string {
        return get_string('decsep', 'langconfig');
    }

    /**
     * Reads a number typed by a teacher in any local format.
     *
     * @param string $text Text.
     * @return float|null Null when it is not a plain number.
     */
    public static function parse_number(string $text): ?float {
        $comma = self::decimal_sign() === ',';
        if ($comma ? str_contains($text, ',') && str_contains($text, '.') : preg_match('/,(?!\d{3}(?!\d))/', $text)) {
            // Moodle reads "9,81" as 981 where the comma separates thousands, and "1.234,5" as 1.2345 elsewhere.
            return null;
        }
        return (new self(self::NUMERICAL, [], false, 0, new unit_config()))->read_number(trim($text));
    }

    /**
     * Complete regular expression for a pattern typed by a teacher. The whole response has to match.
     *
     * @param string $pattern Pattern without delimiters.
     * @param bool $usecase Whether upper and lower case matter.
     * @return string
     */
    private static function build_regex(string $pattern, bool $usecase): string {
        // A control character as delimiter never clashes with the pattern.
        return "\x01^(?:" . str_replace("\x01", '', $pattern) . ")\\z\x01u" . ($usecase ? '' : 'i');
    }

    /**
     * Whether a pattern is a valid regular expression.
     *
     * @param string $pattern Pattern without delimiters.
     * @return bool
     */
    public static function is_valid_pattern(string $pattern): bool {
        // Checked on its own as well: "a)|(b" compiles only inside the wrapper and would undo the anchors.
        return $pattern === self::ANYTHING || (@preg_match("\x01" . $pattern . "\x01u", '') !== false
            && @preg_match(self::build_regex($pattern, true), '') !== false);
    }
}
