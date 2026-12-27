/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The frame's side of a storefront preview, as a consumer's script puts it together.
 *
 * The consumer names its attributes, its messages and its page; nothing here knows what the page shows.
 */
export { carryPictures, scrolledLists } from './carrying.ts';
export { keepInPlace, reportPicks, type Picking } from './clicks.ts';
export { showDrafts, type DraftShowing, type DraftWork } from './drafts.ts';
export { editMode, type EditMode, type EditNames, type EditWays, type Marking } from './editing.ts';
export { editorLink, readiness, type EditorLink, type MessageTarget, type StartSpeech } from './editor-link.ts';
export { bringIntoView } from './in-view.ts';
export { textsOf } from './rules.ts';
export { jsonIn, openedWith, settingsIn, type PreviewSettings, type SettingNames } from './settings.ts';
export { fragmentSwaps, type Replacement } from './swapping.ts';
