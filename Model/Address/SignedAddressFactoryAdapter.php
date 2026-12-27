<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Address;

use Hryvinskyi\StorefrontPreview\Api\SignedAddressFactoryInterface;
use Hryvinskyi\StorefrontPreview\Api\SignedAddressInterface;
use Magento\Framework\UrlInterface;

/**
 * The typed factory of signed addresses, delegating to the factory Magento generates for the class
 */
class SignedAddressFactoryAdapter implements SignedAddressFactoryInterface
{
    /**
     * @param SignedAddressFactory $generated Factory Magento generates for signed addresses
     */
    public function __construct(private readonly SignedAddressFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $route,
        string $subjectName,
        array $factNames = [],
        int $lifetime = 43200,
        ?UrlInterface $urls = null
    ): SignedAddressInterface {
        $settings = [
            'route' => $route,
            'subjectName' => $subjectName,
            'factNames' => $factNames,
            'lifetime' => $lifetime,
        ];

        return $this->generated->create($urls === null ? $settings : $settings + ['urls' => $urls]);
    }
}
