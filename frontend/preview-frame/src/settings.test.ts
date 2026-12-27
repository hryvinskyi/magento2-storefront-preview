/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** What the server prints for the script of the frame, believed only when it is whole and names the script's own editor. */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { closed, EDITOR, opened } from '../test/page.ts';
import { openedWith, settingsIn, type PreviewSettings } from './settings.ts';

afterEach(closed);

const PRINTED = {
    editorOrigin: EDITOR, fragmentAddress: 'https://shop.test/part?sig=0f', expired: false, word: 'Add',
};

function read(printed: string): PreviewSettings | null {
    opened(`<script type="application/json" data-sample-preview>${printed}</script>
        <script data-sample-editor="${EDITOR}"></script>`);

    return settingsIn(document, { origin: 'data-sample-editor', settings: 'data-sample-preview' });
}

for (const fragmentAddress of [PRINTED.fragmentAddress, null]) {
    it(`reads the settings and the consumer’s own, with the address ${fragmentAddress}`, () => {
        assert.deepEqual(read(JSON.stringify({ ...PRINTED, fragmentAddress })), {
            fragmentAddress, expired: false, own: { word: 'Add' },
        });
    });
}

const unreadable: readonly (readonly [string, string])[] = [
    ['are not JSON', '{'],
    ['name another editor than the script does', JSON.stringify({ ...PRINTED, editorOrigin: 'https://other.test' })],
    ['give an address that is no text', JSON.stringify({ ...PRINTED, fragmentAddress: 7 })],
    ['do not say whether the draft is still kept', JSON.stringify({ ...PRINTED, expired: undefined })],
];
for (const [what, printed] of unreadable) {
    it(`reads no settings that ${what}`, () => {
        assert.equal(read(printed), null);
    });
}

it('knows the draft its page was opened with, and that a page may be opened with none', () => {
    opened('');
    const withDraft = openedWith(document);
    history.replaceState(null, '', '/preview');

    assert.deepEqual([withDraft, openedWith(document)], ['first', null]);
});
