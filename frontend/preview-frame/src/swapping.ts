/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * One piece of the page in the place of another, together with its styles.
 *
 * Either all of it is on the page or the page is as it was: when anything the consumer does around the change fails,
 * the piece and the styles before come back, and the consumer puts back what it changed itself.
 */

export interface Replacement {
    readonly previous: HTMLElement;
    readonly next: HTMLElement;
    /** The styles of the newer piece, in place of those the piece before was given. */
    readonly styles: CSSStyleSheet;
    /** Work before the newer piece stands in the page, with its styles already there. */
    prepare?(): void;
    /** Work once it stands there. */
    settle?(): void;
    /** Puts back what `prepare` and `settle` changed; `stood` says whether the newer piece was on the page meanwhile. */
    putBack?(stood: boolean): void;
}

/** Replaces pieces of a page one after another; answers whether the newer piece is on the page. */
export function fragmentSwaps(page: Document): (replacement: Replacement) => boolean {
    let given: CSSStyleSheet | undefined;

    return (replacement) => {
        const { previous, next, styles } = replacement;
        const before = [...page.adoptedStyleSheets];
        page.adoptedStyleSheets = [...before, styles];
        try {
            replacement.prepare?.();
            previous.replaceWith(next);
            replacement.settle?.();
        } catch {
            page.adoptedStyleSheets = before;
            const stood = next.isConnected;
            if (stood) {
                next.replaceWith(previous);
            }
            replacement.putBack?.(stood);

            return false;
        }
        page.adoptedStyleSheets = [...before.filter((sheet) => sheet !== given), styles];
        given = styles;

        return true;
    };
}
