# Storefront Preview for Magento 2

Shows a draft that is not saved on the real storefront, in a frame of the editor that is changing it. This module holds what every such preview needs: an address only this installation can write, a place to keep the draft for a short time, and the messages between the editor and the page in its frame. It draws nothing itself and has no route, no setting and no table. A module that previews something (the *consumer* below) brings the route, the page and the names.

## Requirements

- Magento Open Source or Adobe Commerce, PHP 8.1 to 8.5 (the range `composer.json` allows).
- `hryvinskyi/magento2-clock` ^1.0, `hryvinskyi/magento2-theme-assets` ^1.0.1, `magento/framework` and `magento/module-store`.
- Node.js 22.15 or later, only to build a script from the TypeScript sources.

## Installation

Run from the Magento root.

```bash
composer require hryvinskyi/magento2-storefront-preview
bin/magento module:enable Hryvinskyi_Base Hryvinskyi_Clock Hryvinskyi_HeadTagManager Hryvinskyi_ThemeAssets Hryvinskyi_StorefrontPreview
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento cache:flush
```

## Signed addresses

A consumer names its page and its facts in a virtual type and takes it as `Hryvinskyi\StorefrontPreview\Api\SignedAddressInterface`:

```xml
<virtualType name="VendorBannerPreviewAddress" type="Hryvinskyi\StorefrontPreview\Model\Address\SignedAddress">
    <arguments>
        <argument name="route" xsi:type="string">banner/preview/index</argument>
        <argument name="subjectName" xsi:type="string">banner</argument>
        <argument name="factNames" xsi:type="array">
            <item name="slide" xsi:type="string">slide</item>
        </argument>
    </arguments>
</virtualType>
```

| Argument | What it is |
|---|---|
| `route` | The route of the page |
| `subjectName` | The name the subject's ID has in the address |
| `factNames` | The names of the consumer's own facts, in the order they are signed in |
| `lifetime` | How long an address opens the page, in seconds; 43200 (12 hours) |
| `urls` | The address builder; the storefront's own, also when the admin writes the address |

Declare it in the global `etc/di.xml`, because the admin writes the address and the storefront reads it. A consumer that takes these settings from arguments of its own asks `SignedAddressFactoryInterface::create($route, $subjectName, $factNames, $lifetime, $urls)` instead.

- `urlOf($subjectId, $storeId, $editorOrigin, $visit, $facts)` writes an address. The subject may be 0 for one that is not saved yet. A value with a line break, or a fact that `factNames` does not name, throws `InvalidPreviewFactException` with the name of the fact.
- `read($request, $storeId)` gives back the same subject, store view, origin, visit and facts. It answers null when the installation did not sign the address, when it expired, or when it is for another store view. The consumer checks the form of its own facts.
- `urlAt($route, $request, $storeId)` writes the address of a second route with the same facts, the same signature and the same end of life, for example the route that answers the changed fragment alone.
- `withDraft($address, $token)` and `draftOf($request)` write and read the parameter `draft`. It is not signed, so one address shows each draft its editor keeps. Code that only holds an address takes `DraftAddressInterface` for the same two methods.

The signature is `EncryptorInterface::hash()` over one line `name=value` for each fact, in this order: the subject, `store`, `origin`, `until`, `group`, `day`, then the consumer's facts. A fact the address leaves out is a line with an empty value. The names `store`, `origin`, `until`, `group`, `day`, `sig` and `draft` are taken. Changing the name of a fact or the order ends every address that is open at that moment.

## Kept drafts

`KeptDraftsInterface` keeps a text for 15 minutes in the application cache, which works with every cache type switched off.

```php
$token = $this->drafts->keep('banner', $bannerId, $json, $previousToken);
$json = $this->drafts->textOf('banner', $bannerId, $token);
```

The first argument is the consumer's own name for what it previews. A token reads the subject it was given for and no other. The newer draft is stored before the previous one is removed. When either step fails, `keep()` throws `DraftNotKeptException` and the previous token still reads.

## Answers

`PreviewAccessInterface::answer($signed, $draw)` decides what an address answers, so that a controller only delegates:

```php
return $this->access->answer(
    $this->address->read($this->request, $storeId),
    fn (SignedPreviewInterface $preview): ?ResultInterface => $this->page->of($preview)
);
```

| When | Answer |
|---|---|
| `$signed` is null | 404 without a body; nothing is drawn |
| `$draw` answers null | 410 without a body: the draft is no longer kept, and the editor keeps it again |
| otherwise | what `$draw` answered |

Each answer carries `X-Robots-Tag: noindex`, `Referrer-Policy: no-referrer`, `Cache-Control: no-store, no-cache, must-revalidate`, `Pragma: no-cache` and `X-Content-Type-Options: nosniff` (`PreviewHeadersInterface`). The block that draws the page must be `cacheable="false"`.

`PreviewScriptInterface` prints what the script in the frame needs: `settingsTag()` a block of JSON data with the editor's origin, the address of the fragment, whether the draft expired, and the consumer's own settings; `scriptTag()` the script itself, deferred, with the editor's origin on its tag. The consumer gives the attribute names. A consumer whose settings are printed by a serializer of its own asks `PreviewScriptFactoryInterface::create($serializer)` for the same script instead; the serializer must escape `<` and `>`.

## The messages and the frame

Two folders of TypeScript source, which the consumer's build bundles. Nothing here is built or published to the browser by this module.

- `frontend/preview-protocol/src/protocol.ts`: `previewProtocol<Said, Told>(channel, { fromTheFrame, toTheFrame })` gives both sides of one consumer. Every preview has `ready`, `drawn`, `partClicked` and `partsHidden` from the frame, and `show`, `cancel`, `mode` and `outline` from the editor. `Said` and `Told` are the consumer's own messages, each with a reader. A message is read only on the consumer's channel and with every field of the right kind.
- `frontend/preview-frame/src/index.ts`: the frame's side.

| Function | What it does |
|---|---|
| `editorLink` | Hears the window that frames the page, at the origin the page names, and tells that origin alone |
| `readiness` | Says once that the page has started, and that the draft it was opened with is gone |
| `settingsIn`, `jsonIn`, `openedWith` | Read what `PreviewScriptInterface` printed, and the draft the page was opened with |
| `showDrafts` | Fetches the newest draft asked for and has it drawn; an overtaken one is dropped; the shop has ten seconds |
| `fragmentSwaps` | Puts one piece of the page and its styles in the place of another, or leaves the page as it was |
| `carryPictures`, `scrolledLists` | Keep the pictures on the screen and the scrolled lists through a swap |
| `editMode` | Edit and Try it, and the outline of the chosen part. The look of the outline is the consumer's style |
| `keepInPlace`, `reportPicks` | No link or form leaves the page; a click names the nearest part |
| `bringIntoView`, `textsOf` | A part into view; a list of texts from posted data |

A frame put together:

```ts
import { editMode, editorLink, keepInPlace, readiness, reportPicks } from 'Hryvinskyi_StorefrontPreview/preview-frame';
import { frame } from './protocol.ts'; // previewProtocol(...).frame

const link = editorLink(document, window.parent, 'data-banner-editor');
if (link !== null) {
    const editing = editMode(() => document.querySelector('.banner'), names);
    link.listen(frame.hearing({ show, cancel, mode: ({ mode }) => editing.turn(mode), outline: ({ partId, label }) => editing.outline(partId, label) }));
    reportPicks(document, 'data-banner-part', { active: editing.inEdit, picked: (part) => link.tell(frame.partClicked(part)) });
    keepInPlace(document);
    readiness(link, frame, null)();
}
```

The consumer's `tsconfig.json` maps each source once for every layout the module can be installed in:

```json
"paths": {
    "Hryvinskyi_StorefrontPreview/preview-protocol": [
        "../../../StorefrontPreview/frontend/preview-protocol/src/protocol.ts",
        "../../../magento2-storefront-preview/frontend/preview-protocol/src/protocol.ts",
        "../../../../../../vendor/hryvinskyi/magento2-storefront-preview/frontend/preview-protocol/src/protocol.ts"
    ],
    "Hryvinskyi_StorefrontPreview/preview-frame": [
        "../../../StorefrontPreview/frontend/preview-frame/src/index.ts",
        "../../../magento2-storefront-preview/frontend/preview-frame/src/index.ts",
        "../../../../../../vendor/hryvinskyi/magento2-storefront-preview/frontend/preview-frame/src/index.ts"
    ]
}
```

## Tests

- Unit: `vendor/bin/phpunit -c app/code/Hryvinskyi/StorefrontPreview/phpunit.xml.dist`, run from the Magento root.
- Integration: the platform's harness in `dev/tests/integration`, one run at a time against its database. `cd dev/tests/integration && php -d memory_limit=4G ../../../vendor/bin/phpunit -c phpunit.xml ../../../app/code/Hryvinskyi/StorefrontPreview/Test/Integration`.
- Static analysis: PHPStan 2.x at level 10 with the package's `phpstan.neon.dist`, and `vendor/bin/phpcs --standard=app/code/Hryvinskyi/StorefrontPreview/phpcs.xml.dist app/code/Hryvinskyi/StorefrontPreview`.
- TypeScript: in `frontend/preview-protocol` and in `frontend/preview-frame`, `npm ci`, then `npm run check` and `npm test`.
