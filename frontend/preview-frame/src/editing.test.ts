/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Edit and Try it: in Edit the part the editor chose is outlined under its label and brought into view once; in Try it
 * the page carries no mark of the editor.
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { closed, element, opened } from '../test/page.ts';
import { editMode, type EditMode } from './editing.ts';

afterEach(closed);

const NAMES = {
    part: 'data-s-part', edit: 'data-s-edit', try: 'data-s-try', selected: 'data-s-selected', label: 'data-s-label',
};
const ROOT = '<section><div data-s-part=\'a"]\'>Links<p data-s-part=\'a"]\'>More</p></div><div data-s-part="b">Rows</div></section>';

function edited(): EditMode {
    opened(ROOT);
    const mode = editMode(() => document.querySelector('section'), NAMES);
    mode.dress(element('section'));

    return mode;
}

/** What the page shows of the editor. */
const marks = (): object => ({
    root: element('section').getAttributeNames(),
    selected: Array.from(document.querySelectorAll('[data-s-selected]'), (part) => part.textContent),
});

it('outlines the outermost place of the chosen part under its label, which is text, and one part at a time', () => {
    const { outline } = edited();

    outline('b', 'Rows');
    outline('a"]', '<em>Links</em>');
    const chosen = marks();
    outline(null, '');

    assert.deepEqual(chosen, { root: ['data-s-edit'], selected: ['LinksMore<em>Links</em>'] });
    assert.deepEqual([marks(), element('section').textContent], [{ root: ['data-s-edit'], selected: [] }, 'LinksMoreRows']);
});

it('takes every mark away in Try it and draws the one chosen meanwhile back in Edit', () => {
    const { outline, turn, inEdit } = edited();
    outline('a"]', '');

    const turned = turn('try');
    outline('b', '');
    const trying = [marks(), inEdit()];
    const back = [turn('edit'), turn('edit')];

    assert.deepEqual([turned, trying], [true, [{ root: ['data-s-try'], selected: [] }, false]]);
    assert.deepEqual([back, marks()], [[true, false], { root: ['data-s-edit'], selected: ['Rows'] }]);
});

it('gives a newer drawing of the page the marks of the one before', () => {
    const { outline, dress } = edited();
    outline('b', '');
    document.body.innerHTML = ROOT;

    dress(element('section'));

    assert.deepEqual(marks(), { root: ['data-s-edit'], selected: ['Rows'] });
});

it('brings a chosen part into view once, as soon as a drawing of the page holds it', () => {
    const { outline, dress, look } = edited();
    const drawn = (): void => {
        const part = element('[data-s-part="new"]');
        part.getClientRects = () => Object.assign([new DOMRect(0, 900, 10, 10)], { item: () => null });
        part.getBoundingClientRect = () => new DOMRect(0, 900, 10, 10);
    };
    const page = document.scrollingElement;
    assert.ok(page);
    Object.defineProperty(page, 'clientHeight', { configurable: true, value: 800 });
    outline('new', '');
    look();
    const before = page.scrollTop;
    element('section').insertAdjacentHTML('beforeend', '<div data-s-part="new"></div>');
    drawn();

    dress(element('section'));
    look();
    const brought = page.scrollTop;
    page.scrollTop = 0;
    outline('new', 'Renamed');
    look();

    assert.deepEqual({ before, brought, again: page.scrollTop }, { before: 0, brought: 150, again: 0 });
});
