<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api;

use Magento\Framework\Controller\ResultInterface;

/**
 * The headers of every answer of a preview: no cache keeps it, no search engine lists it, no browser takes it for
 * another kind of content, and no page it links to is told its address
 *
 * @api
 */
interface PreviewHeadersInterface
{
    /**
     * Set the headers on an answer
     *
     * @param ResultInterface $result
     * @return ResultInterface the same answer
     */
    public function applyTo(ResultInterface $result): ResultInterface;
}
