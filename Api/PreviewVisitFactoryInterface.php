<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api;

use Hryvinskyi\StorefrontPreview\Api\Data\PreviewVisitInterface;
use Hryvinskyi\StorefrontPreview\Api\Exception\InvalidPreviewVisitException;

/**
 * Makes the visit a preview is drawn for
 *
 * @api
 */
interface PreviewVisitFactoryInterface
{
    /**
     * Make a visit
     *
     * @param int $customerGroupId 0 for a guest
     * @param string $day the day in the store's calendar, `Y-m-d`
     * @return PreviewVisitInterface
     * @throws InvalidPreviewVisitException when the group is below 0 or the day is not in the calendar
     */
    public function create(int $customerGroupId, string $day): PreviewVisitInterface;
}
