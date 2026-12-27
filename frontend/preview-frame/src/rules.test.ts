/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** Rules of the frame that need no page. */
import assert from 'node:assert/strict';
import { it } from 'node:test';
import { textsOf } from './rules.ts';

for (const [what, value, read] of [
    ['texts', ['a', 'b'], ['a', 'b']],
    ['something that is no list', 'a', null],
    ['a list with something that is no text', ['a', 7], null],
] as const) {
    it(`reads ${what} as ${JSON.stringify(read)}`, () => {
        assert.deepEqual(textsOf(value), read);
    });
}
