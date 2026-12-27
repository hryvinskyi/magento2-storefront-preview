<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api;

use Magento\Framework\UrlInterface;

/**
 * Makes the signed addresses of a consumer that takes its settings from arguments of its own
 *
 * A consumer whose settings are fixed declares a virtual type of `Model\Address\SignedAddress` instead.
 *
 * @api
 */
interface SignedAddressFactoryInterface
{
    /**
     * Make the addresses of one preview
     *
     * @param string $route the route of the page
     * @param string $subjectName the name of the subject in the address
     * @param list<string> $factNames the names of the consumer's own facts, in the order they are signed in
     * @param int $lifetime how long an address opens the page, in seconds
     * @param UrlInterface|null $urls null for the storefront's own
     * @return SignedAddressInterface
     */
    public function create(
        string $route,
        string $subjectName,
        array $factNames = [],
        int $lifetime = 43200,
        ?UrlInterface $urls = null
    ): SignedAddressInterface;
}
