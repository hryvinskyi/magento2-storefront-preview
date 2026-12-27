<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api;

use Magento\Framework\App\RequestInterface;

/**
 * The token of a kept draft in the address of a page
 *
 * The token is not one of the signed facts: one signed address shows every draft its editor keeps.
 *
 * @api
 */
interface DraftAddressInterface
{
    /**
     * Add the token of a draft to an address
     *
     * @param string $address an address without a token and without a fragment
     * @param string $token
     * @return string
     */
    public function withDraft(string $address, string $token): string;

    /**
     * Get the token a request names
     *
     * @param RequestInterface $request
     * @return string|null null when it names none
     */
    public function draftOf(RequestInterface $request): ?string;
}
