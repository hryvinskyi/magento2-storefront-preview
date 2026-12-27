<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api\Data;

/**
 * Whom a preview is drawn for, and on which day
 *
 * @api
 */
interface PreviewVisitInterface
{
    /**
     * Get the customer group the preview is drawn for
     *
     * @return int 0 for a guest
     */
    public function getCustomerGroupId(): int;

    /**
     * Get the day the preview is drawn for, in the store's calendar
     *
     * @return string `Y-m-d`
     */
    public function getDay(): string;
}
