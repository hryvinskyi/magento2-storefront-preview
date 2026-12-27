<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Address;

use Hryvinskyi\StorefrontPreview\Api\Data\PreviewVisitInterface;
use Hryvinskyi\StorefrontPreview\Api\Data\SignedPreviewInterface;

/**
 * The typed factory of what signed addresses ask for, delegating to the factory Magento generates for the class
 */
class SignedPreviewFactoryAdapter implements SignedPreviewFactoryInterface
{
    /**
     * @param SignedPreviewFactory $generated Factory Magento generates for what signed addresses ask for
     */
    public function __construct(private readonly SignedPreviewFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        int $subjectId,
        int $storeId,
        string $editorOrigin,
        ?PreviewVisitInterface $visit,
        array $facts
    ): SignedPreviewInterface {
        return $this->generated->create()->withPreview($subjectId, $storeId, $editorOrigin, $visit, $facts);
    }
}
