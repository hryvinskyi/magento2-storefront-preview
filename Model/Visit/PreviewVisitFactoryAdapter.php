<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Visit;

use Hryvinskyi\StorefrontPreview\Api\Data\PreviewVisitInterface;
use Hryvinskyi\StorefrontPreview\Api\PreviewVisitFactoryInterface;

/**
 * The typed factory of visits, delegating to the factory Magento generates for the class
 */
class PreviewVisitFactoryAdapter implements PreviewVisitFactoryInterface
{
    /**
     * @param PreviewVisitFactory $generated Factory Magento generates for visits
     */
    public function __construct(private readonly PreviewVisitFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(int $customerGroupId, string $day): PreviewVisitInterface
    {
        return $this->generated->create()->withVisit($customerGroupId, $day);
    }
}
