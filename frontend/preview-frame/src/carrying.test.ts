/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** What a piece of the page hands on to the one that takes its place, so that only what changed is seen to change. */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { closed, element, opened } from '../test/page.ts';
import { carryPictures, scrolledLists } from './carrying.ts';

afterEach(closed);

it('moves the pictures already on the screen to where the newer piece has the same ones', () => {
    opened('<div id="old"><img src="/a.jpg"><img src="/b.jpg"></div><div id="new"><img src="/c.jpg"><img src="/a.jpg"></div>');
    const onTheScreen = element('#old img');

    carryPictures(element('#old'), element('#new'));

    assert.ok(element('#new img:last-child') === onTheScreen, 'the picture is the same element');
    assert.deepEqual(
        Array.from(document.querySelectorAll('img'), (picture) => picture.getAttribute('src')),
        ['/a.jpg', '/b.jpg', '/c.jpg', '/a.jpg'],
        'both pieces keep every picture',
    );
});

it('scrolls each list to where the list of the same part was', () => {
    const lists = '<ul class="rows"></ul><div data-s-part="b"><ul class="rows"></ul></div>';
    opened(`<div id="old">${lists}</div><div id="new">${lists}</div>`);
    const old = element('#old [data-s-part] ul');
    old.scrollTop = 120;
    old.scrollLeft = 8;

    scrolledLists(element('#old'), 'data-s-part')(element('#new'));

    assert.deepEqual(
        Array.from(element('#new').querySelectorAll('ul'), ({ scrollTop, scrollLeft }) => [scrollTop, scrollLeft]),
        [[0, 0], [120, 8]],
    );
});
