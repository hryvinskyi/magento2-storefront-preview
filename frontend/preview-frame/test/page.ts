/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { previewProtocol, type NoMessages } from '../../preview-protocol/src/protocol.ts';

/** The origin of the editor that frames the page. */
export const EDITOR = 'https://editor.test';

/** The protocol of a consumer without messages of its own. */
export const sample = previewProtocol<NoMessages, NoMessages>('sample:preview', { fromTheFrame: {}, toTheFrame: {} });

/** Opens a page of the shop with this markup in its body. */
export function opened(markup: string, url = 'https://shop.test/preview?draft=first'): void {
    GlobalRegistrator.register({ url, width: 1280, height: 800 });
    document.body.innerHTML = markup;
}

export async function closed(): Promise<void> {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
}

/** An element the page must hold. */
export function element(selector: string): HTMLElement {
    const found = document.querySelector<HTMLElement>(selector);
    assert.ok(found !== null, `the page holds ${selector}`);

    return found;
}

/** Lets everything the browser had queued run. */
export const settled = (): Promise<void> => new Promise((done) => {
    setTimeout(done, 0);
});
