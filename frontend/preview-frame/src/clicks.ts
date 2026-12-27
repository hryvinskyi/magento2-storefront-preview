/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** What a click in the frame does, and what it says. */

/**
 * Keeps the frame on its page: a link with an address leads nowhere and no form is sent, because either would leave
 * the person looking at another page of the shop in place of their draft. Only that is stopped. Every listener of the
 * page still hears the click, and anything else a click does goes on.
 */
export function keepInPlace(page: Document): void {
    page.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a[href]') !== null) {
            event.preventDefault();
        }
    });
    page.addEventListener('submit', (event) => event.preventDefault());
    // A script that sends a form itself raises no submit event.
    for (const form of page.querySelectorAll('form')) {
        form.submit = () => undefined;
    }
}

export interface Picking {
    /** Whether a click picks a part now. */
    active(): boolean;
    picked(partId: string): void;
}

/**
 * Tells which part a person clicked: the nearest element around the click that carries an identifier.
 *
 * @param attribute The attribute the consumer's server marks its parts with
 */
export function reportPicks(page: Document, attribute: string, picking: Picking): void {
    page.addEventListener('click', ({ target }) => {
        const part = target instanceof Element ? target.closest(`[${attribute}]`)?.getAttribute(attribute) : null;
        if (part && picking.active()) {
            picking.picked(part);
        }
    });
}
