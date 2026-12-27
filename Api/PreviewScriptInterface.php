<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api;

/**
 * What the page of a preview prints for the script in its frame
 *
 * The consumer gives the names of the attributes, and its script gives the same names to `preview-frame`.
 *
 * @api
 */
interface PreviewScriptInterface
{
    /**
     * Get the settings of the script, as a block of JSON data
     *
     * @param string $attribute the attribute the script finds the block by
     * @param string $editorOrigin
     * @param string|null $fragmentAddress the signed address a newer draft is fetched from; null for none
     * @param bool $expired whether the draft the page was asked for is no longer kept
     * @param array<string,mixed> $own the consumer's own settings by name
     * @return string
     */
    public function settingsTag(
        string $attribute,
        string $editorOrigin,
        ?string $fragmentAddress,
        bool $expired,
        array $own = []
    ): string;

    /**
     * Get the tag that loads the script, once the page is parsed
     *
     * @param string $fileId the script, for example `Vendor_Module::js/preview.js`
     * @param string $originAttribute the attribute of the tag the script reads the editor's origin from
     * @param string $editorOrigin
     * @return string
     */
    public function scriptTag(string $fileId, string $originAttribute, string $editorOrigin): string;
}
