/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a piece of the page hands on to the one that takes its place, so the change of a word is seen as the change of
 * a word: the pictures that are already on the screen, and where its lists are scrolled to.
 *
 * A picture written the same is the same picture. The element itself moves, because a new one with the same address is
 * empty until the browser has drawn it, even when the file is at hand.
 */

function byName<T extends Element>(elements: Iterable<T>, nameOf: (element: T) => string): Map<string, T[]> {
    const named = new Map<string, T[]>();
    for (const element of elements) {
        const name = nameOf(element);
        named.set(name, [...(named.get(name) ?? []), element]);
    }

    return named;
}

/** Two elements change places, so both pieces stay whole, whichever of them the page goes on showing. */
function exchange(one: Element, other: Element): void {
    const place = one.ownerDocument.createComment('');
    one.replaceWith(place);
    other.replaceWith(one);
    place.replaceWith(other);
}

/** Moves each picture of `previous` to where `next` has the same one. */
export function carryPictures(previous: Element, next: Element): void {
    const written = (picture: Element): string => picture.outerHTML;
    const drawn = byName(previous.querySelectorAll('img'), written);
    for (const picture of next.querySelectorAll('img')) {
        const same = drawn.get(written(picture))?.shift();
        if (same) {
            exchange(same, picture);
        }
    }
}

/**
 * Notes where the lists of `previous` are scrolled to; the function returned scrolls those of `next` there.
 *
 * @param attribute The attribute that carries the identifier of a part. A list is known by the part it stands in and
 *        by its first class, which a newer drawing writes the same.
 */
export function scrolledLists(previous: Element, attribute: string): (next: Element) => void {
    const nameOf = (element: Element): string =>
        `${element.closest(`[${attribute}]`)?.getAttribute(attribute) ?? ''} ${element.classList[0] ?? ''}`;
    const scrolled = [previous, ...previous.querySelectorAll('*')]
        .filter(({ scrollTop, scrollLeft }) => scrollTop !== 0 || scrollLeft !== 0)
        .map((element) => ({ name: nameOf(element), top: element.scrollTop, left: element.scrollLeft }));

    return (next) => {
        const lists = byName([next, ...next.querySelectorAll('*')], nameOf);
        for (const { name, top, left } of scrolled) {
            const list = lists.get(name)?.[0];
            if (list) {
                list.scrollTop = top;
                list.scrollLeft = left;
            }
        }
    };
}
