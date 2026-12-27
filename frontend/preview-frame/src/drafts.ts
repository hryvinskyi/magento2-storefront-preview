/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Newer drafts on the page, without loading it again.
 *
 * The newest draft asked for wins: one that was overtaken is aborted and never drawn or told of, also when its answer
 * is already waiting for the browser to draw. The shop has ten seconds to answer. What became of a draft is told once.
 */
import type { DrawnOutcome } from '../../preview-protocol/src/protocol.ts';
import { DRAFT } from './settings.ts';

/** How long the shop has to answer, in milliseconds. */
const PATIENCE = 10_000;

/** What the shop answers for a draft that is no longer kept. */
const GONE = 410;

/** What the consumer knows of its page. */
export interface DraftWork<Fragment> {
    /** The signed address of the fragment; null for a page that has none. */
    readonly address: string | null;
    /** The token of the draft the page shows since it was loaded; null when it shows none. */
    readonly openedWith: string | null;
    /** Whether the page still shows the draft it was opened with, so that nothing need be fetched. */
    stillShown(): boolean;
    /** The fragment in the shop's answer, read before anything of the page changes; null when it holds none. */
    parse(answer: unknown): Fragment | null;
    /** Puts the fragment on the page; false when the page is left as it was. */
    swap(fragment: Fragment): boolean;
    drawn(token: string, outcome: DrawnOutcome): void;
}

export interface DraftShowing {
    show(token: string): void;
    /** Drops the draft that is on its way or waiting to be drawn, and tells nothing of it. */
    cancel(): void;
}

/** What came of asking the shop: a fragment to draw, or an outcome without one. */
type Answer<Fragment> =
    | { readonly fragment: Fragment }
    | { readonly outcome: Exclude<DrawnOutcome, 'shown'> };

/** Work done with the next drawing of the page; at once in a tab out of sight, which the browser does not draw. */
function whenDrawn(view: Window, work: () => void): void {
    if (view.document.visibilityState === 'hidden') {
        work();
        return;
    }
    view.requestAnimationFrame(work);
}

/** The address of the fragment with this draft; null for one that is not of the page's own origin. */
function draftAddress(view: Window, address: string | null, token: string): string | null {
    const url = address === null ? null : new URL(address, view.location.href);
    if (url === null || url.origin !== view.location.origin) {
        return null;
    }
    url.searchParams.set(DRAFT, token);

    return url.href;
}

async function answered<Fragment>(
    view: Window,
    address: string | null,
    parse: (answer: unknown) => Fragment | null,
    signal: AbortSignal,
): Promise<Answer<Fragment>> {
    if (address === null) {
        return { outcome: 'refused' };
    }
    const response = await view.fetch(address, {
        mode: 'same-origin', redirect: 'error', cache: 'no-store', signal, headers: { Accept: 'application/json' },
    });
    if (!response.ok) {
        return { outcome: response.status === GONE ? 'expired' : 'refused' };
    }
    const fragment = parse(await response.json());

    return fragment === null ? { outcome: 'refused' } : { fragment };
}

export function showDrafts<Fragment>(view: Window, work: DraftWork<Fragment>): DraftShowing {
    let { openedWith } = work;
    let pending: AbortController | undefined;
    const cancel = (): void => pending?.abort();
    view.addEventListener('pagehide', cancel);

    /** Whether the fragment is on the page; work that fails has left the page as it was. */
    function swapped(fragment: Fragment): boolean {
        try {
            return work.swap(fragment);
        } catch {
            return false;
        }
    }

    function show(token: string): void {
        cancel();
        if (token === openedWith && work.stillShown()) {
            work.drawn(token, 'shown');
            return;
        }
        const request = new AbortController();
        pending = request;
        const deadline = AbortSignal.timeout(PATIENCE);
        const settle = (outcome: DrawnOutcome): void => {
            if (!request.signal.aborted) {
                request.abort();
                work.drawn(token, outcome);
            }
        };
        const refuse = (): void => settle('refused');
        deadline.addEventListener('abort', refuse, { once: true, signal: request.signal });

        const signal = AbortSignal.any([request.signal, deadline]);
        void answered(view, draftAddress(view, work.address, token), work.parse, signal).then((answer) => {
            if ('outcome' in answer) {
                settle(answer.outcome);
                return;
            }
            // The shop has answered; how long the browser takes to draw no longer counts.
            deadline.removeEventListener('abort', refuse);
            whenDrawn(view, () => {
                if (request.signal.aborted) {
                    return;
                }
                const shown = swapped(answer.fragment);
                openedWith = shown ? null : openedWith;
                settle(shown ? 'shown' : 'refused');
            });
        }).catch(refuse);
    }

    return { show, cancel };
}
