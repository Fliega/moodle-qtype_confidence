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
 * Live payoff preview and preset loader of the confidence question editing form.
 *
 * Mirrors \qtype_confidence\grading\scorer with its matrix and quadratic strategies. The server
 * checks the values again when the form is saved, so this preview never decides a mark.
 *
 * @module     qtype_confidence/author_simulator
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Reads a number typed in the form, with a dot or a comma.
 *
 * @param {string} raw Typed text.
 * @param {number} limit Largest absolute value.
 * @returns {number|null}
 */
const readNumber = (raw, limit) => {
    const text = String(raw ?? '').trim().replace(',', '.');
    if (!/^[-+]?(\d+\.?\d*|\.\d+)$/.test(text)) {
        return null;
    }
    const value = Number(text);
    return Math.abs(value) <= limit ? value : null;
};

/**
 * Formats a mark with a sign and at most two decimals.
 *
 * @param {number} value Mark.
 * @returns {string}
 */
const formatMark = (value) => {
    const rounded = Math.round(value * 100) / 100;
    const text = Math.abs(rounded).toLocaleString(document.documentElement.lang || undefined, {maximumFractionDigits: 2});
    if (rounded > 0) {
        return '+' + text;
    }
    return rounded < 0 ? '\u2212' + text : text;
};

/**
 * Multipliers of the payoff matrix: the preset values, or the custom ones in the form.
 *
 * @param {function} value Reads a form field by name.
 * @param {object} config Settings from the server.
 * @param {number} rows Number of payoff rows.
 * @returns {{right: Array, wrong: Array}}
 */
const matrixValues = (value, config, rows) => {
    const preset = config.presets[value('preset')];
    if (preset) {
        return preset[rows];
    }
    const result = {right: [], wrong: []};
    for (let row = 0; row < rows; row++) {
        result.right.push(readNumber(value(`payoffright[${row}]`), config.limit));
        result.wrong.push(readNumber(value(`payoffwrong[${row}]`), config.limit));
    }
    return result;
};

/**
 * Builds the multiplier function of the chosen strategy.
 *
 * @param {function} value Reads a form field by name.
 * @param {object} config Settings from the server.
 * @param {number} rows Number of payoff rows.
 * @returns {function|null} Multiplier for an accuracy and a confidence sample, or null while a value is invalid.
 */
const strategy = (value, config, rows) => {
    if (value('gradingmethod') === 'brier') {
        const max = readNumber(value('briermax'), config.limit);
        const min = readNumber(value('briermin'), config.limit);
        const credit = value('doubtcredit') === '1';
        if (max === null || max <= 0 || (credit && (min === null || min >= max))) {
            return null;
        }
        return (accuracy, sample) => {
            const right = 1 - (1 - sample.p) ** 2;
            const wrong = 1 - sample.p ** 2;
            if (credit) {
                return min + (max - min) * (accuracy * right + (1 - accuracy) * wrong);
            }
            return max * (accuracy * right + (1 - accuracy) * (wrong - 1));
        };
    }
    const matrix = matrixValues(value, config, rows);
    if (matrix.right.includes(null) || matrix.wrong.includes(null)) {
        return null;
    }
    return (accuracy, sample) => (accuracy > 0 ? accuracy * matrix.right[sample.row - 1] : matrix.wrong[sample.row - 1]);
};

/**
 * Adds a cell to a table row.
 *
 * @param {HTMLTableRowElement} tr Row.
 * @param {string} tag Cell tag.
 * @param {string} text Text.
 * @param {string} className Classes.
 * @returns {HTMLElement}
 */
const addCell = (tr, tag, text, className) => {
    const cell = document.createElement(tag);
    cell.textContent = text;
    cell.className = className;
    tr.appendChild(cell);
    return cell;
};

/**
 * Starts the preview.
 *
 * @param {string} rootId Id of the root of the preview.
 */
export const init = (rootId) => {
    const root = document.getElementById(rootId);
    const form = root ? root.closest('form') : null;
    if (!form || root.dataset.qconfReady) {
        return;
    }
    root.dataset.qconfReady = '1';
    root.hidden = false;
    const config = JSON.parse(root.dataset.qconfConfig);
    const body = root.querySelector('[data-qconf-rows]');
    const invalid = root.querySelector('[data-qconf-invalid]');
    const customise = root.querySelector('[data-qconf-customise]');
    const value = (name) => {
        const field = form.elements.namedItem(name);
        return field ? field.value : '';
    };
    const rowCount = () => (value('confidenceui') === 'tiers5' ? 5 : 3);

    const render = () => {
        const samples = config.scales[value('confidenceui')] || config.scales.tiers3;
        const multiplier = strategy(value, config, rowCount());
        customise.hidden = value('gradingmethod') === 'brier' || !config.presets[value('preset')];
        invalid.hidden = multiplier !== null;
        body.replaceChildren();
        if (multiplier === null) {
            return;
        }
        const outcomes = samples.map((sample) => [multiplier(1, sample), multiplier(0, sample)]);
        const best = value('normalise') === '0' ? 1 : Math.max(...outcomes.flat());
        const factor = best > 0 ? 1 / best : 1;
        const negative = value('floormode') === 'negative';
        const mark = readNumber(value('defaultmark'), Number.MAX_SAFE_INTEGER) ?? 1;
        samples.forEach((sample, index) => {
            const tr = document.createElement('tr');
            addCell(tr, 'th', sample.label, 'fw-normal').scope = 'row';
            outcomes[index].forEach((outcome) => {
                let fraction = outcome * factor;
                if (!negative) {
                    fraction = Math.max(0, Math.min(1, fraction));
                }
                let tone = 'text-body-secondary';
                if (fraction !== 0) {
                    tone = fraction > 0 ? 'text-success' : 'text-danger';
                }
                addCell(tr, 'td', formatMark(fraction * mark), 'text-end ' + tone);
            });
            body.appendChild(tr);
        });
    };

    customise.addEventListener('click', () => {
        const preset = config.presets[value('preset')];
        if (!preset) {
            return;
        }
        const rows = rowCount();
        preset[rows].right.forEach((multiplier, row) => {
            form.elements.namedItem(`payoffright[${row}]`).value = String(multiplier);
            form.elements.namedItem(`payoffwrong[${row}]`).value = String(preset[rows].wrong[row]);
        });
        const select = form.elements.namedItem('preset');
        select.value = 'custom';
        select.dispatchEvent(new Event('change', {bubbles: true}));
        form.elements.namedItem('payoffright[0]').focus();
    });
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    render();
};
