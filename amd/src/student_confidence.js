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

/**
 * Confidence selector of a confidence question: risk pill, number hotkeys and the percentage slider.
 *
 * The marks at stake come from the server, so nothing here knows the grading rules.
 *
 * @module     qtype_confidence/student_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Reads a percentage typed by the student.
 *
 * @param {string} raw Typed text.
 * @returns {number|null} Whole number from 0 to 100, or null.
 */
const readPercent = (raw) => {
    const text = raw.trim();
    if (!/^\d{1,3}$/.test(text)) {
        return null;
    }
    const value = Number(text);
    return value <= 100 ? value : null;
};

/**
 * Shows what the student can gain or lose with a choice.
 *
 * @param {HTMLElement} root Root of the selector.
 * @param {object} outcomes Right and wrong outcome per confidence value.
 * @param {number|string|null} value Chosen value, or null.
 */
const showRisk = (root, outcomes, value) => {
    const pill = root.querySelector('[data-qconf-pill]');
    const outcome = value === null ? null : outcomes[value];
    if (!outcome) {
        pill.textContent = root.dataset.qconfNone;
    } else {
        pill.textContent = root.dataset.qconfPilltemplate.replace('{right}', outcome[0]).replace('{wrong}', outcome[1]);
    }
    pill.classList.toggle('qconf-pill-empty', !outcome);
};

/**
 * Links the slider and the percentage input.
 *
 * @param {HTMLElement} root Root of the selector.
 * @param {object} outcomes Right and wrong outcome per percentage.
 */
const initSlider = (root, outcomes) => {
    const range = root.querySelector('[data-qconf-range]');
    const number = root.querySelector('[data-qconf-number]');
    range.hidden = false;
    const take = () => {
        if (number.value !== range.value) {
            number.value = range.value;
            number.dispatchEvent(new Event('change', {bubbles: true}));
        }
        showRisk(root, outcomes, range.value);
    };
    range.addEventListener('input', take);
    // A click on the handle where it stands changes nothing for the browser, but it is a choice.
    range.addEventListener('click', take);
    const read = () => {
        const value = readPercent(number.value);
        if (value !== null) {
            range.value = value;
        }
        showRisk(root, outcomes, value);
    };
    number.addEventListener('input', read);
    // After "Back" or a reload, the browser may have filled in a later choice than the page was made with.
    read();
};

/**
 * Adds number hotkeys to the confidence levels. Arrow keys come with the radio buttons.
 *
 * @param {HTMLElement} root Root of the selector.
 * @param {object} outcomes Right and wrong outcome per level.
 */
const initLevels = (root, outcomes) => {
    const radios = Array.from(root.querySelectorAll('input[type="radio"]'));
    root.addEventListener('change', (e) => {
        if (radios.includes(e.target)) {
            showRisk(root, outcomes, e.target.value);
        }
    });
    // After "Back" or a reload, the browser may have filled in a later choice than the page was made with.
    showRisk(root, outcomes, radios.find((radio) => radio.checked)?.value ?? null);
    root.addEventListener('keydown', (e) => {
        if (e.altKey || e.ctrlKey || e.metaKey || !radios.includes(e.target) || !/^[1-9]$/.test(e.key)) {
            return;
        }
        const radio = radios[Number(e.key) - 1];
        if (radio) {
            e.preventDefault();
            radio.checked = true;
            radio.focus();
            radio.dispatchEvent(new Event('change', {bubbles: true}));
        }
    });
};

/**
 * Starts the selector.
 *
 * @param {string} rootId Id of the root of the selector.
 */
export const init = (rootId) => {
    const root = document.getElementById(rootId);
    if (!root || root.dataset.qconfReady) {
        return;
    }
    root.dataset.qconfReady = '1';
    const outcomes = JSON.parse(root.dataset.qconfOutcomes);
    if (root.querySelector('[data-qconf-range]')) {
        initSlider(root, outcomes);
    } else {
        initLevels(root, outcomes);
    }
};
