/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Clicks in the frame: nothing in it leads away from the page it shows, everything else is left to happen, and in Edit
 * the nearest part around a click is the one a person picked.
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { closed, element, opened } from '../test/page.ts';
import { keepInPlace, reportPicks } from './clicks.ts';

afterEach(closed);

/** Clicks; answers whether the browser would still do what the click asks. */
const click = (selector: string): boolean =>
    element(selector).dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

it('stops a link with an address and leaves every other click to happen', () => {
    opened('<a href="/bags"><b>Bags</b></a><button type="button">Open</button>');
    const seen: string[] = [];
    document.body.addEventListener('click', ({ target }) => void seen.push(target instanceof Element ? target.tagName : ''));
    keepInPlace(document);

    assert.deepEqual({ link: click('a b'), button: click('button') }, { link: false, button: true });
    assert.deepEqual(seen, ['B', 'BUTTON'], 'the page’s own scripts hear both');
});

it('sends no form, neither by its button nor by a script', () => {
    opened('<form action="/results"><input name="q"></form>');
    const form = document.querySelector('form');
    assert.ok(form);
    let sent = 0;
    form.submit = () => { sent += 1; };
    form.submit();
    keepInPlace(document);

    form.submit();
    const wouldSend = form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

    assert.deepEqual({ sent, wouldSend }, { sent: 1, wouldSend: false });
});

it('names the nearest part around a click while parts are picked, and nothing otherwise', () => {
    opened('<div data-sample-part="list"><p data-sample-part="row"><b>Bags</b></p></div><i data-sample-part="">Off</i><u>No</u>');
    const picked: string[] = [];
    let picking = true;
    reportPicks(document, 'data-sample-part', { active: () => picking, picked: (part) => void picked.push(part) });

    click('b');
    click('i');
    click('u');
    picking = false;
    click('b');

    assert.deepEqual(picked, ['row']);
});
