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
 * What an address of a preview answers
 *
 * @api
 */
interface PreviewAccessInterface
{
    /**
     * Answer 404 for an address that is not signed, 410 for a draft that is no longer kept, and what is drawn otherwise
     *
     * Every answer carries the headers of PreviewHeadersInterface; 404 and 410 have no body.
     *
     * @template TSigned of object
     * @param TSigned|null $signed what the address asks for; null when it is not signed
     * @param callable $draw draws it; null when the draft is no longer kept
     * @phpstan-param callable(TSigned): ?ResultInterface $draw
     * @return ResultInterface
     */
    public function answer(?object $signed, callable $draw): ResultInterface;
}
