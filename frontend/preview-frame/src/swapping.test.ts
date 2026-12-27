/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** One piece of the page in the place of another, with its styles: all of it, or the page as it was. */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { closed, element, opened } from '../test/page.ts';
import { fragmentSwaps } from './swapping.ts';

afterEach(closed);

function piece(title: string): HTMLElement {
    const next = document.createElement('section');
    next.textContent = title;

    return next;
}

function sheet(rule: string): CSSStyleSheet {
    const styles = new CSSStyleSheet();
    styles.replaceSync(rule);

    return styles;
}

const rules = (): string[] =>
    document.adoptedStyleSheets.map(({ cssRules }) => cssRules[0]?.cssText.replace(/\s.*/s, '') ?? '');

it('keeps the page’s own styles and those of the newest piece alone', () => {
    opened('<section>First</section>');
    document.adoptedStyleSheets = [sheet('.theme {}')];
    const swap = fragmentSwaps(document);

    swap({ previous: element('section'), next: piece('Second'), styles: sheet('.second {}') });
    const shown = swap({ previous: element('section'), next: piece('Third'), styles: sheet('.third {}') });

    assert.deepEqual([shown, element('section').textContent, rules()], [true, 'Third', ['.theme', '.third']]);
    assert.equal(document.querySelectorAll('section').length, 1);
});

for (const [when, stood] of [['before', false], ['once', true]] as const) {
    it(`leaves the page as it was when the consumer’s work fails ${when} the piece stands in it`, () => {
        opened('<section>First</section>');
        const swap = fragmentSwaps(document);
        swap({ previous: element('section'), next: piece('Second'), styles: sheet('.second {}') });
        const previous = element('section');
        const putBack: boolean[] = [];
        const fail = (): void => { throw new Error('No room'); };

        const shown = swap({
            previous, next: piece('Third'), styles: sheet('.third {}'),
            ...(stood ? { settle: fail } : { prepare: fail }),
            putBack: (stoodInThePage) => void putBack.push(stoodInThePage),
        });

        assert.deepEqual(
            [shown, element('section').textContent, previous.isConnected, rules(), putBack],
            [false, 'Second', true, ['.second'], [stood]],
        );
    });
}
