/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A newer draft on the page: the newest one asked for is fetched from the shop and shown with the next drawing of the
 * page, and the editor is told once what became of each draft that was not overtaken.
 */
import assert from 'node:assert/strict';
import { afterEach, it, type TestContext } from 'node:test';
import type { DrawnOutcome } from '../../preview-protocol/src/protocol.ts';
import { closed, opened, settled } from '../test/page.ts';
import { showDrafts, type DraftShowing } from './drafts.ts';

afterEach(closed);

const ADDRESS = 'https://shop.test/part?store=3&sig=0f';

interface Asked {
    readonly url: string;
    readonly options: RequestInit;
    answer(response: Response): Promise<void>;
}

interface Frame extends DraftShowing {
    readonly asked: readonly Asked[];
    readonly told: readonly (readonly [string, DrawnOutcome])[];
    readonly swapped: readonly string[];
    asks(index?: number): Asked;
    /** The browser draws the page. */
    paint(): void;
}

interface Given {
    readonly address?: string | null;
    readonly openedWith?: string | null;
    readonly stillShown?: () => boolean;
    readonly swap?: (title: string) => boolean;
}

function frame({ address = ADDRESS, openedWith = null, stillShown = () => true, swap = () => true }: Given = {}): Frame {
    opened('');
    const asked: Asked[] = [];
    const told: (readonly [string, DrawnOutcome])[] = [];
    const swapped: string[] = [];
    const paints: FrameRequestCallback[] = [];
    window.requestAnimationFrame = (paint) => paints.push(paint);
    window.fetch = (url, options = {}) => new Promise<Response>((respond) => {
        asked.push({
            url: String(url),
            options,
            async answer(response): Promise<void> {
                respond(response);
                await settled();
            },
        });
    });
    const showing = showDrafts<string>(window, {
        address,
        openedWith,
        stillShown,
        parse: (answer) => (typeof answer === 'string' ? answer : null),
        swap(title): boolean {
            const shown = swap(title);
            swapped.push(title);

            return shown;
        },
        drawn: (token, outcome) => void told.push([token, outcome]),
    });

    return {
        ...showing,
        asked,
        told,
        swapped,
        asks(index = 0): Asked {
            const one = asked[index];
            assert.ok(one, 'the shop was asked');

            return one;
        },
        paint: () => paints.splice(0).forEach((paint) => paint(0)),
    };
}

it('asks the signed address for the draft and shows it with the next drawing of the page', async () => {
    const { show, asks, paint, swapped, told } = frame();

    show('second');
    await asks().answer(Response.json('Bags'));
    const before = [...swapped];
    paint();

    assert.equal(asks().url, `${ADDRESS}&draft=second`);
    assert.deepEqual([asks().options.redirect, asks().options.cache], ['error', 'no-store']);
    assert.deepEqual({ before, swapped, told }, { before: [], swapped: ['Bags'], told: [['second', 'shown']] });
});

it('shows a draft at once in a tab nobody sees, which the browser does not draw', async () => {
    const { show, asks, told } = frame();
    Object.defineProperty(document, 'visibilityState', { configurable: true, value: 'hidden' });

    show('second');
    await asks().answer(Response.json('Bags'));

    assert.deepEqual(told, [['second', 'shown']]);
});

it('drops a draft that a newer one overtook, on its way or waiting to be drawn', async () => {
    const { show, asks, paint, swapped, told } = frame();

    show('first');
    show('second');
    await asks(0).answer(Response.json('First'));
    await asks(1).answer(Response.json('Second'));
    show('third');
    paint();
    await asks(2).answer(Response.json('Third'));
    paint();

    assert.equal(asks(0).options.signal?.aborted, true);
    assert.deepEqual({ swapped, told }, { swapped: ['Third'], told: [['third', 'shown']] });
});

for (const [when, stop] of [
    ['the editor takes it back', ({ cancel }: Frame): void => cancel()],
    ['the page goes away', (): void => void window.dispatchEvent(new Event('pagehide'))],
] as const) {
    it(`shows and tells nothing of a draft once ${when}`, async () => {
        const page = frame();

        page.show('second');
        await page.asks().answer(Response.json('Bags'));
        stop(page);
        page.paint();

        assert.deepEqual({ swapped: page.swapped, told: page.told }, { swapped: [], told: [] });
    });
}

const answers: readonly (readonly [string, () => Response, DrawnOutcome])[] = [
    ['is no longer kept', () => new Response('', { status: 410 }), 'expired'],
    ['the shop does not answer for', () => new Response('', { status: 404 }), 'refused'],
    ['the shop answers with something else for', () => Response.json({ title: 'Bags' }), 'refused'],
    ['the shop answers no JSON for', () => new Response('<html></html>'), 'refused'],
];
for (const [what, response, outcome] of answers) {
    it(`tells that a draft that ${what} is ${outcome}`, async () => {
        const { show, asks, paint, told } = frame();

        show('second');
        await asks().answer(response());
        paint();

        assert.deepEqual(told, [['second', outcome]]);
    });
}

for (const [how, swap] of [
    ['is not put on the page', () => false],
    ['fails on the page', () => { throw new Error('No room'); }],
] as const) {
    it(`tells once that a draft that ${how} is refused`, async () => {
        const { show, asks, paint, told } = frame({ swap });

        show('second');
        await asks().answer(Response.json('Bags'));
        paint();

        assert.deepEqual(told, [['second', 'refused']]);
    });
}

for (const [what, address] of [['no address', null], ['an address of another origin', 'https://other.test/part']] as const) {
    it(`refuses a draft without a request when it has ${what} to ask`, async () => {
        const { show, asked, told } = frame({ address });

        show('second');
        await settled();

        assert.deepEqual({ asked: asked.length, told }, { asked: 0, told: [['second', 'refused']] });
    });
}

interface Deadline {
    readonly ms: number;
    readonly pass: () => void;
}

/** The deadlines set from now on, which pass when the test says so. */
function deadlinesIn(context: TestContext): readonly Deadline[] {
    const set: Deadline[] = [];
    context.mock.method(AbortSignal, 'timeout', (ms: number) => {
        const deadline = new AbortController();
        set.push({ ms, pass: () => deadline.abort() });

        return deadline.signal;
    });

    return set;
}

it('gives up on the shop after ten seconds and tells it once', async (context: TestContext) => {
    const { show, asks, told } = frame();
    const deadlines = deadlinesIn(context);

    show('second');
    deadlines[0]?.pass();
    await asks().answer(Response.json('Bags'));

    assert.deepEqual([deadlines[0]?.ms, asks().options.signal?.aborted], [10000, true]);
    assert.deepEqual(told, [['second', 'refused']]);
});

it('draws a draft the shop answered in time however late the browser draws', async (context: TestContext) => {
    const { show, asks, paint, told } = frame();
    const deadlines = deadlinesIn(context);

    show('second');
    await asks().answer(Response.json('Bags'));
    deadlines[0]?.pass();
    paint();

    assert.deepEqual(told, [['second', 'shown']]);
});

it('asks nothing for the draft its page was opened with, until another one takes its place', async () => {
    const { show, asks, asked, paint, told } = frame({ openedWith: 'first' });

    show('first');
    const atFirst = asked.length;
    show('second');
    await asks().answer(Response.json('Bags'));
    paint();
    show('first');

    assert.deepEqual([atFirst, asked.length], [0, 2]);
    assert.deepEqual(told, [['first', 'shown'], ['second', 'shown']]);
});

it('asks for the draft its page was opened with when the page does not show it', () => {
    const { show, asked } = frame({ openedWith: 'first', stillShown: () => false });

    show('first');

    assert.equal(asked.length, 1);
});
