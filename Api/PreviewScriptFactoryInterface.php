<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api;

use Magento\Framework\Serialize\SerializerInterface;

/**
 * Makes the script of a consumer that prints its settings with a serializer of its own
 *
 * A consumer without one takes PreviewScriptInterface instead.
 *
 * @api
 */
interface PreviewScriptFactoryInterface
{
    /**
     * Make the script of one preview
     *
     * @param SerializerInterface $serializer one that escapes `<` and `>`, so that no value can close the element
     * @return PreviewScriptInterface
     */
    public function create(SerializerInterface $serializer): PreviewScriptInterface;
}
