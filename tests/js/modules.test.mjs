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
 * The choice of the confidence and the preview of the payoffs, in the page of a quiz and in the editing form.
 *
 * @module     qtype_confidence/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {key, load, modules, page, send, template, type} from './kit/moodle.mjs';

const TEMPLATE = 'If right: {right} | If wrong: {wrong}';
const NONE = 'Choose how sure you are.';

/** Selector of one question with three levels. */
const levels = (id, checked = 0) => template('confidence_selector', {id: `${id}_qconf`, name: id, legend: 'How sure are you?', readonly: false, slider: false,
    outcomes: JSON.stringify({1: ['+1 marks', '0 marks'], 2: ['+1.5 marks', '−0.5 marks'], 3: ['+2 marks', '−1.5 marks']}), pilltemplate: TEMPLATE,
    none: NONE, pill: NONE, hint: 'Use the number keys.', levels: [1, 2, 3].map((value) => ({value, id: `${id}${value}`, label: `Level ${value}`, checked: value === checked}))});

/** Selector with a percentage. */
const slider = (value = '') => template('confidence_selector', {id: 'q1_qconf', name: 'q1', legend: 'How sure are you, in percent?', readonly: false, slider: true,
    outcomes: JSON.stringify(Array.from({length: 101}, (none, percent) => [`+${percent}`, `−${percent}`])), pilltemplate: TEMPLATE, none: NONE, pill: NONE,
    value, rangevalue: value === '' ? 33 : value, sliderlabel: 'Slider'});

/** Opens a page with selectors. Counts the changes that the quiz would save. */
const attempt = async(...selectors) => {
    page(`<form>${selectors.join('')}</form>`);
    const {init} = await load('student_confidence');
    const changes = [];
    document.querySelector('form').addEventListener('change', (event) => changes.push([event.target.name, event.target.value]));
    const roots = [...document.querySelectorAll('[data-qconf-selector]')];
    roots.forEach((root) => init(root.id));
    return {init, changes, roots, pill: (index = 0) => roots[index].querySelector('[data-qconf-pill]').textContent};
};

for (const name of modules()) {
    test(`${name} loads and exports something`, async() => {
        page();
        assert.ok(Object.keys(await load(name)).length);
    });
}

test('A number key chooses a level, saves it once and shows what is at stake', async() => {
    const {init, changes, roots, pill} = await attempt(levels('q1'), levels('q2'));
    init('q1_qconf');
    init('missing');
    const radios = roots[0].querySelectorAll('input');
    assert.equal(pill(), NONE);
    radios[0].focus();
    assert.equal(key(radios[0], '3'), false);
    assert.deepEqual(changes, [['q1', '3']]);
    assert.ok(radios[2].checked && document.activeElement === radios[2]);
    assert.equal(pill(), 'If right: +2 marks | If wrong: −1.5 marks');
    // The other question on the page keeps its own state.
    assert.equal(pill(1), NONE);
    assert.ok([...roots[1].querySelectorAll('input')].every((radio) => !radio.checked));
    // Shortcuts of the browser and keys without a level are left alone.
    assert.equal(key(radios[2], '1', {ctrlKey: true}), true);
    assert.equal(key(radios[2], '4'), true);
    assert.ok(radios[2].checked);
});

test('The slider fills in the percentage, and the percentage moves the slider', async() => {
    const {changes, roots, pill} = await attempt(slider());
    const [range, number] = roots[0].querySelectorAll('input');
    assert.equal(range.hidden, false);
    assert.equal(pill(), NONE);
    range.value = '70';
    send(range, 'input');
    assert.equal(number.value, '70');
    assert.equal(pill(), 'If right: +70 | If wrong: −70');
    type(number, '5');
    assert.equal(range.value, '5');
    for (const wrong of ['101', '-1', '5.5', '1e1', '']) {
        type(number, wrong);
        assert.equal(pill(), NONE, wrong);
        assert.equal(range.value, '5');
    }
    assert.deepEqual(changes[0], ['q1', '70']);
});

test('A click on the handle where it stands is a choice', async() => {
    const {changes, roots, pill} = await attempt(slider());
    const [range, number] = roots[0].querySelectorAll('input');
    send(range, 'click');
    assert.equal(number.value, '33');
    assert.deepEqual(changes, [['q1', '33']]);
    assert.equal(pill(), 'If right: +33 | If wrong: −33');
    send(range, 'click');
    assert.equal(changes.length, 1);
});

test('After "Back", the marks at stake fit the choice the browser has filled in', async() => {
    const radios = await attempt(levels('q1', 2));
    assert.equal(radios.pill(), 'If right: +1.5 marks | If wrong: −0.5 marks');
    const percent = await attempt(slider('80'));
    assert.equal(percent.pill(), 'If right: +80 | If wrong: −80');
    assert.deepEqual([...radios.changes, ...percent.changes], []);
});

/** Opens the editing form with the preview of the payoffs. */
const simulator = async(values = {}) => {
    const scale = (...samples) => samples.map(([label, p, row]) => ({label, p, row}));
    const config = {limit: 10, scales: {tiers3: scale(['Low', 0.33, 1], ['Medium', 0.67, 2], ['High', 1, 3]),
        tiers5: scale(['1', 0.2, 1], ['2', 0.4, 2], ['3', 0.6, 3], ['4', 0.8, 4], ['5', 1, 5]), slider: scale(['0%', 0, 1], ['100%', 1, 3])},
    presets: {gardner: {3: {right: [1, 1.5, 2], wrong: [0, -0.5, -1.5]}, 5: {right: [1, 1.25, 1.5, 1.75, 2], wrong: [0, -0.25, -0.5, -1, -1.5]}}}};
    const fields = {confidenceui: 'tiers3', gradingmethod: 'matrix', preset: 'gardner', normalise: '1', floormode: 'negative', defaultmark: '2', briermin: '-1',
        briermax: '1', doubtcredit: '0', ...Object.fromEntries([0, 1, 2, 3, 4].flatMap((row) => [[`payoffright[${row}]`, '0'], [`payoffwrong[${row}]`, '0']])), ...values};
    page(`<form>${Object.keys(fields).map((name) => `<input name="${name}">`).join('')}${template('payoff_simulator', {id: 's1', config: JSON.stringify(config)})}</form>`);
    const form = document.querySelector('form');
    Object.entries(fields).forEach(([name, value]) => {
        form.elements.namedItem(name).value = value;
    });
    const {init} = await load('author_simulator');
    init('s1');
    const root = document.getElementById('s1');
    return {
        form, root,
        rows: () => [...root.querySelectorAll('[data-qconf-rows] tr')].map((row) => [...row.children].slice(1).map((cell) => cell.textContent)),
        invalid: () => !root.querySelector('[data-qconf-invalid]').hidden,
        customise: root.querySelector('[data-qconf-customise]'),
        set: (name, value) => type(form.elements.namedItem(name), value),
    };
};

test('The preview shows the marks of the preset and follows the form', async() => {
    const preview = await simulator();
    assert.equal(preview.root.hidden, false);
    assert.deepEqual(preview.rows(), [['+1', '0'], ['+1.5', '−0.5'], ['+2', '−1.5']]);
    preview.set('floormode', 'zero');
    assert.deepEqual(preview.rows()[2], ['+2', '0']);
    preview.set('normalise', '0');
    assert.deepEqual(preview.rows()[2], ['+2', '0']);
    preview.set('confidenceui', 'tiers5');
    assert.equal(preview.rows().length, 5);
});

test('Own multipliers start from the preset, and a wrong number is named', async() => {
    const preview = await simulator();
    preview.customise.click();
    assert.equal(preview.form.elements.namedItem('preset').value, 'custom');
    assert.equal(preview.customise.hidden, true);
    assert.deepEqual(preview.rows(), [['+1', '0'], ['+1.5', '−0.5'], ['+2', '−1.5']]);
    preview.set('payoffwrong[2]', '-1,0');
    assert.deepEqual(preview.rows()[2], ['+2', '−1']);
    for (const wrong of ['', 'x', '11', '1e1', '--1']) {
        preview.set('payoffwrong[2]', wrong);
        assert.ok(preview.invalid(), wrong);
        assert.deepEqual(preview.rows(), []);
    }
    preview.set('payoffwrong[2]', '-2');
    assert.ok(!preview.invalid());
});

test('The quadratic rule follows its limits', async() => {
    const preview = await simulator({gradingmethod: 'brier', confidenceui: 'slider', defaultmark: '1'});
    assert.deepEqual(preview.rows(), [['0', '0'], ['+1', '−1']]);
    preview.set('doubtcredit', '1');
    assert.deepEqual(preview.rows(), [['−1', '+1'], ['+1', '−1']]);
    preview.set('briermin', '1');
    assert.ok(preview.invalid());
});
