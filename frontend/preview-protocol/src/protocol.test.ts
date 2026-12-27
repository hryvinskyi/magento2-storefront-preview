/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What an editor and the page in its frame say to each other: the messages every preview has, and those one consumer
 * adds. Each side reads only what the other side says, on its own channel and in the shape the message was built in.
 */
import assert from 'node:assert/strict';
import { it } from 'node:test';
import { identifier, previewProtocol } from './protocol.ts';

const CHANNEL = 'sample:preview';

interface SaidByTheSampleFrame {
    /** A person picked the row with this number. */
    rowPicked: { readonly row: number };
}
interface ToldToTheSampleFrame {
    colour: { readonly name: string };
}

const numberOrNull = (value: unknown): number | null => (typeof value === 'number' ? value : null);

const { frame, editor } = previewProtocol<SaidByTheSampleFrame, ToldToTheSampleFrame>(CHANNEL, {
    fromTheFrame: {
        rowPicked: (fields) => {
            const row = numberOrNull(fields['row']);

            return row === null ? null : { row };
        },
    },
    toTheFrame: {
        colour: (fields) => {
            const name = identifier(fields['name']);

            return name === null ? null : { name };
        },
    },
});

it('reads every message the other side builds, as it was built', () => {
    const said = [
        frame.ready(), frame.partClicked('a'), frame.partsHidden(['a', 'b']), frame.partsHidden([]),
        frame.drawn('0f', 'shown'), frame.drawn('0f', 'expired'), frame.drawn('0f', 'refused'),
        frame.own('rowPicked', { row: 3 }),
    ];
    const told = [
        editor.show('0f'), editor.cancel(), editor.mode('edit'), editor.mode('try'), editor.outline('a', 'Links'),
        editor.outline(null, ''), editor.own('colour', { name: 'red' }),
    ];

    assert.deepEqual(said.map(editor.read), said);
    assert.deepEqual(told.map(frame.read), told);
});

it('writes the messages every preview has as plain data on the channel', () => {
    assert.deepEqual(
        [frame.drawn('0f', 'shown'), editor.outline(null, '')],
        [
            { channel: 'sample:preview', type: 'drawn', token: '0f', outcome: 'shown' },
            { channel: 'sample:preview', type: 'outline', partId: null, label: '' },
        ],
    );
});

const on = (type: string, fields: object = {}): object => ({ channel: CHANNEL, type, ...fields });

const unreadByTheEditor: readonly (readonly [string, unknown])[] = [
    ['anything that is no message', 'ready'],
    ['a message of another channel', { ...frame.ready(), channel: 'another:preview' }],
    ['a message only an editor posts', editor.show('0f')],
    ['a name every object has', on('toString')],
    ['a click on a part without its name', on('partClicked', { partId: '' })],
    ['hidden parts that are no list', on('partsHidden', { partIds: 'a' })],
    ['hidden parts with one that has no name', on('partsHidden', { partIds: ['a', 7] })],
    ['a drawing without its token', on('drawn', { outcome: 'shown' })],
    ['a drawing with an outcome nobody knows', on('drawn', { token: '0f', outcome: 'late' })],
    ['a message of the consumer with a field of another kind', on('rowPicked', { row: '3' })],
];
for (const [what, posted] of unreadByTheEditor) {
    it(`the editor does not read ${what}`, () => {
        assert.equal(editor.read(posted), null);
    });
}

const unreadByTheFrame: readonly (readonly [string, unknown])[] = [
    ['a draft without its token', on('show')],
    ['a mode nobody knows', on('mode', { mode: 'look' })],
    ['an outline of a part that has no name', on('outline', { partId: 7, label: 'Links' })],
    ['an outline without its label', on('outline', { partId: 'a' })],
    ['a message of the consumer without its field', on('colour')],
];
for (const [what, posted] of unreadByTheFrame) {
    it(`the frame does not read ${what}`, () => {
        assert.equal(frame.read(posted), null);
    });
}

it('hands on the fields a message has, and nothing else that was posted with them', () => {
    assert.deepEqual(frame.read({ ...editor.show('0f'), extra: 1 }), editor.show('0f'));
    assert.deepEqual(editor.read({ ...frame.own('rowPicked', { row: 3 }), extra: 1 }), frame.own('rowPicked', { row: 3 }));
});

it('gives each message, of the preview or of the consumer, to what hears messages of its name', () => {
    const heard: string[] = [];
    const hear = frame.hearing({
        show: ({ token }) => heard.push(`show ${token}`),
        cancel: () => heard.push('cancel'),
        mode: ({ mode }) => heard.push(`mode ${mode}`),
        outline: ({ partId }) => heard.push(`outline ${partId}`),
        colour: ({ name }) => heard.push(`colour ${name}`),
    });

    hear(editor.show('0f'));
    hear(editor.own('colour', { name: 'red' }));
    hear(on('colour'));

    assert.deepEqual(heard, ['show 0f', 'colour red']);
});

it('tells the types of the consumer’s messages apart by their names', () => {
    const message = editor.read(frame.own('rowPicked', { row: 3 }));

    // Compiles only while `row` is a number of this message alone.
    const next: number | null = message?.type === 'rowPicked' ? message.row + 1 : null;

    assert.equal(next, 4);
});
