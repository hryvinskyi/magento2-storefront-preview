/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Edit and Try it.
 *
 * In Edit the page carries the mark of Edit, and the part the editor chose is outlined. In Try it the page is what a
 * visitor sees, and the choice waits. How an outline looks is the consumer's own style; here are only the attributes
 * it is written for.
 */
import type { PreviewMode } from '../../preview-protocol/src/protocol.ts';
import { bringIntoView } from './in-view.ts';

/** The attributes of the consumer. */
export interface EditNames {
    /** Carries the identifier of a part. */
    readonly part: string;
    /** On the piece of the page being edited, while it is edited. */
    readonly edit: string;
    /** On the same piece, while it is tried. */
    readonly try: string;
    /** On an outlined place of the chosen part. */
    readonly selected: string;
    /** On the label drawn into it. */
    readonly label: string;
}

/** How a chosen part is marked, for a consumer that marks it in a way of its own. */
export interface Marking {
    mark(place: HTMLElement, label: string): void;
    /** Takes away every mark in the piece. */
    clear(piece: HTMLElement): void;
}

export interface EditWays {
    readonly marking?: Marking;
    /** The places a part is drawn at, for a consumer that does not count all of them. */
    readonly placesOf?: (piece: HTMLElement, partId: string) => readonly HTMLElement[];
}

export interface EditMode {
    inEdit(): boolean;
    /** Outlines a part, now or as soon as a drawing holds it; null outlines none. */
    outline(partId: string | null, label: string): void;
    /** Whether the mode changed. */
    turn(mode: PreviewMode): boolean;
    /** Gives a newer drawing of the piece the marks it needs. */
    dress(piece: HTMLElement): void;
    /** Brings a newly chosen part into view, once, when it is drawn. */
    look(): void;
}

/** Marks a place with one attribute, and draws the label into it as text. */
function labelled({ selected, label }: EditNames): Marking {
    return {
        mark(place, text): void {
            place.setAttribute(selected, '');
            if (text !== '') {
                const drawn = place.ownerDocument.createElement('span');
                drawn.setAttribute(label, '');
                drawn.textContent = text;
                place.append(drawn);
            }
        },
        clear(piece): void {
            piece.querySelectorAll(`[${selected}]`).forEach((place) => place.removeAttribute(selected));
            piece.querySelectorAll(`[${label}]`).forEach((drawn) => drawn.remove());
        },
    };
}

/** The outermost places of a part: what it draws under itself is not marked again. */
const outermost = (places: readonly HTMLElement[]): readonly HTMLElement[] =>
    places.filter((place) => !places.some((other) => other !== place && other.contains(place)));

/**
 * @param piece The piece of the page being edited, as it is now; null while the page shows none
 */
export function editMode(piece: () => HTMLElement | null, names: EditNames, ways: EditWays = {}): EditMode {
    const marking = ways.marking ?? labelled(names);
    const placesOf = ways.placesOf ?? ((around: HTMLElement, partId: string): readonly HTMLElement[] =>
        Array.from(around.querySelectorAll<HTMLElement>(`[${names.part}]`))
            .filter((place) => place.getAttribute(names.part) === partId));
    let mode: PreviewMode = 'edit';
    let chosen: { readonly partId: string; readonly label: string } | null = null;
    /** Whether the chosen part is still to be brought into view: a new one is drawn only with the next draft. */
    let unseen = false;

    const inEdit = (): boolean => mode === 'edit';

    function dress(current: HTMLElement): void {
        current.toggleAttribute(names.edit, inEdit());
        current.toggleAttribute(names.try, !inEdit());
        marking.clear(current);
        if (chosen !== null && inEdit()) {
            for (const place of outermost(placesOf(current, chosen.partId))) {
                marking.mark(place, chosen.label);
            }
        }
    }

    function look(): void {
        const current = piece();
        const place = unseen && inEdit() && current !== null && chosen !== null
            ? placesOf(current, chosen.partId)[0]
            : undefined;
        if (place !== undefined && bringIntoView(place)) {
            unseen = false;
        }
    }

    function dressCurrent(): void {
        const current = piece();
        if (current !== null) {
            dress(current);
        }
    }

    return {
        inEdit,
        dress,
        look,
        outline(partId, label): void {
            unseen = partId !== chosen?.partId || unseen;
            chosen = partId === null ? null : { partId, label };
            dressCurrent();
            look();
        },
        turn(next): boolean {
            if (next === mode) {
                return false;
            }
            mode = next;
            dressCurrent();

            return true;
        },
    };
}
