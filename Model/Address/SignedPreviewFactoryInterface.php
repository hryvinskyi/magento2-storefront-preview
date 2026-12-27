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
 * Makes what a signed address asks for
 */
interface SignedPreviewFactoryInterface
{
    /**
     * Make what a signed address asks for
     *
     * @param int $subjectId
     * @param int $storeId
     * @param string $editorOrigin
     * @param PreviewVisitInterface|null $visit
     * @param array<string,string> $facts
     * @return SignedPreviewInterface
     */
    public function create(
        int $subjectId,
        int $storeId,
        string $editorOrigin,
        ?PreviewVisitInterface $visit,
        array $facts
    ): SignedPreviewInterface;
}
