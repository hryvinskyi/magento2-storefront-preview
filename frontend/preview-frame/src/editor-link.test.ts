/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The frame and the editor that shows it: the frame hears the window that frames it, at the origin the page names, on
 * the consumer's own channel, and tells that origin alone.
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { closed, EDITOR, opened, sample } from '../test/page.ts';
import { editorLink, readiness, type EditorLink } from './editor-link.ts';

afterEach(closed);

const ORIGIN = 'data-sample-editor';

interface Framed {
    readonly link: EditorLink;
    readonly told: readonly unknown[];
    posts(data: unknown, from?: { readonly origin?: string; readonly source?: unknown }): void;
}

function framed(): Framed {
    opened(`<script ${ORIGIN}="${EDITOR}"></script>`);
    const told: unknown[] = [];
    const editor = { postMessage: (message: unknown, origin: string): void => void told.push([message, origin]) };
    const link = editorLink(document, editor, ORIGIN);
    assert.ok(link !== null);

    return {
        link,
        told,
        posts(data, { origin = EDITOR, source = editor } = {}): void {
            const event = new MessageEvent('message', { data, origin });
            // The browser names the window a message was posted from.
            Object.defineProperty(event, 'source', { value: source });
            window.dispatchEvent(event);
        },
    };
}

const { show } = sample.editor;
const strangers: readonly (readonly [string, unknown, { readonly origin?: string; readonly source?: unknown }])[] = [
    ['from another origin', show('other'), { origin: 'https://elsewhere.test' }],
    ['from another window', show('other'), { source: { name: 'another window' } }],
    ['on another channel', { ...show('other'), channel: 'another:preview' }, {}],
    ['without a field', { channel: 'sample:preview', type: 'show' }, {}],
    ['with a field of another kind', { ...show('other'), token: 7 }, {}],
];
for (const [how, data, from] of strangers) {
    it(`does nothing for a message posted ${how}, and obeys the editor after it`, () => {
        const { link, posts } = framed();
        const shown: string[] = [];
        const nothing = (): void => undefined;
        link.listen(sample.frame.hearing({
            show: ({ token }) => shown.push(token), cancel: nothing, mode: nothing, outline: nothing,
        }));

        posts(data, from);
        posts(show('first'));

        assert.deepEqual(shown, ['first']);
    });
}

it('tells the origin the page names, and no other', () => {
    const { link, told } = framed();

    link.tell(sample.frame.partClicked('a'));

    assert.deepEqual(told, [[sample.frame.partClicked('a'), EDITOR]]);
});

for (const [what, script] of [
    ['names no editor', '<script></script>'],
    ['would tell every origin', `<script ${ORIGIN}="*"></script>`],
] as const) {
    it(`has no editor to hear or to tell on a page that ${what}`, () => {
        opened(script);

        assert.equal(editorLink(document, { postMessage: () => assert.fail('told') }, ORIGIN), null);
    });
}

it('says once that it is ready, however often the page starts', () => {
    const { link, told } = framed();
    const ready = readiness(link, sample.frame, null);

    ready();
    ready();

    assert.deepEqual(told, [[sample.frame.ready(), EDITOR]]);
});

it('says after it is ready that the draft the page was opened with is no longer kept', () => {
    const { link, told } = framed();

    readiness(link, sample.frame, '0f')();

    assert.deepEqual(told, [[sample.frame.ready(), EDITOR], [sample.frame.drawn('0f', 'expired'), EDITOR]]);
});
