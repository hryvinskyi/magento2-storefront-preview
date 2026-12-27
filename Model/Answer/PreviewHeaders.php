<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Answer;

use Hryvinskyi\StorefrontPreview\Api\PreviewHeadersInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * The headers of every answer of a preview, in place of those the answer had under the same names
 */
class PreviewHeaders implements PreviewHeadersInterface
{
    private const HEADERS = [
        'X-Robots-Tag' => 'noindex',
        'Referrer-Policy' => 'no-referrer',
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
        'Pragma' => 'no-cache',
        'X-Content-Type-Options' => 'nosniff',
    ];

    /**
     * @inheritDoc
     */
    public function applyTo(ResultInterface $result): ResultInterface
    {
        foreach (self::HEADERS as $name => $value) {
            $result->setHeader($name, $value, true);
        }

        return $result;
    }
}
