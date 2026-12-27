/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** Rules of the frame that need no page. */

/** A list of texts; null for anything else. */
export function textsOf(value: unknown): readonly string[] | null {
    if (!Array.isArray(value)) {
        return null;
    }
    const listed: readonly unknown[] = value;
    const texts = listed.filter((one) => typeof one === 'string');

    return texts.length === listed.length ? texts : null;
}
