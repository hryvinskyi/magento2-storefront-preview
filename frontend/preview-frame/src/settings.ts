/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** What the server prints for the script of the frame, and the draft the page was opened with. */

type Fields = Readonly<Record<string, unknown>>;

/** The attributes the consumer's server gives the script's own tag and the block of its settings. */
export interface SettingNames {
    /** On the script: the origin of the editor. */
    readonly origin: string;
    /** On the block of JSON data. */
    readonly settings: string;
}

export interface PreviewSettings {
    /** The signed address a newer draft is fetched from; null for none. */
    readonly fragmentAddress: string | null;
    /** Whether the draft the page was asked for is no longer kept. */
    readonly expired: boolean;
    /** The consumer's own settings, not checked yet. */
    readonly own: Fields;
}

/** The parameter of the address that names a kept draft; the server reads and writes the same one. */
export const DRAFT = 'draft';

const isRecord = (value: unknown): value is Fields =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

/** The data in the JSON block that carries this attribute; null where the page has none that reads. */
export function jsonIn(page: Document, attribute: string): unknown {
    const printed = page.querySelector(`script[type="application/json"][${attribute}]`)?.textContent ?? '';
    try {
        return JSON.parse(printed);
    } catch {
        return null;
    }
}

/** The settings of the script; null unless they are whole and name the editor the script's own tag names. */
export function settingsIn(page: Document, names: SettingNames): PreviewSettings | null {
    const printed = jsonIn(page, names.settings);
    if (!isRecord(printed)) {
        return null;
    }
    const { editorOrigin, fragmentAddress, expired, ...own } = printed;
    if (editorOrigin !== page.querySelector(`script[${names.origin}]`)?.getAttribute(names.origin)
        || !(fragmentAddress === null || typeof fragmentAddress === 'string')
        || typeof expired !== 'boolean') {
        return null;
    }

    return { fragmentAddress, expired, own };
}

/** The token of the draft the page was opened with; null for a page opened with none. */
export const openedWith = (page: Document): string | null => new URL(page.URL).searchParams.get(DRAFT) || null;
