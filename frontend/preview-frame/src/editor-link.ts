/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The frame and the editor that shows it.
 *
 * What is posted to the frame is believed only when both facts hold: it came from the origin the page names, and from
 * the window that frames the page. Every message of the frame goes to that one origin. A page that names no origin is
 * no preview: it hears nobody and tells nobody, and its links are its own business.
 */
import type { DrawnOutcome } from '../../preview-protocol/src/protocol.ts';

/** A window a message may be posted to. */
export interface MessageTarget {
    postMessage(message: unknown, targetOrigin: string): void;
}

export interface EditorLink {
    tell(message: object): void;
    /** Hands on what the editor posts, for as long as the document lives. */
    listen(hear: (posted: unknown) => void): void;
}

/** The messages a page starts with. */
export interface StartSpeech {
    ready(): object;
    drawn(token: string, outcome: DrawnOutcome): object;
}

/**
 * The link to the editor; null on a page that names none.
 *
 * @param editor The window that frames the page
 * @param attribute The attribute of the script's own tag that carries the editor's origin
 */
export function editorLink(page: Document, editor: MessageTarget, attribute: string): EditorLink | null {
    const origin = page.querySelector(`script[${attribute}]`)?.getAttribute(attribute) ?? '';
    const view = page.defaultView;
    if (origin === '' || origin === '*' || view === null) {
        return null;
    }

    return {
        tell: (message) => editor.postMessage(message, origin),
        listen: (hear) => view.addEventListener('message', (event: MessageEvent) => {
            if (event.source === editor && event.origin === origin) {
                hear(event.data);
            }
        }),
    };
}

/**
 * What the consumer calls when its page has started; the editor is told once, however often that happens.
 *
 * @param expired The token the page was opened with when its draft is no longer kept, so the editor keeps it again
 */
export function readiness(link: Pick<EditorLink, 'tell'>, speech: StartSpeech, expired: string | null): () => void {
    let told = false;

    return () => {
        if (told) {
            return;
        }
        told = true;
        link.tell(speech.ready());
        if (expired !== null) {
            link.tell(speech.drawn(expired, 'expired'));
        }
    };
}
