<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Visit;

use Hryvinskyi\StorefrontPreview\Api\Data\PreviewVisitInterface;
use Hryvinskyi\StorefrontPreview\Api\Exception\InvalidPreviewVisitException;

/**
 * A visit, immutable
 *
 * A new instance is a guest of no day; its values arrive through withVisit(), which checks them and answers a filled
 * copy.
 */
class PreviewVisit implements PreviewVisitInterface
{
    private const DAY = '/^(\d{4})-(\d{2})-(\d{2})$/D';

    /**
     * @var int
     */
    private int $customerGroupId = 0;

    /**
     * @var string
     */
    private string $day = '';

    /**
     * Get a copy holding these values
     *
     * @param int $customerGroupId
     * @param string $day
     * @return self
     * @throws InvalidPreviewVisitException when the group is below 0 or the day is not in the calendar
     */
    public function withVisit(int $customerGroupId, string $day): self
    {
        if ($customerGroupId < 0) {
            throw new InvalidPreviewVisitException(
                InvalidPreviewVisitException::CUSTOMER_GROUP,
                'A customer group is 0 or more.'
            );
        }
        if (preg_match(self::DAY, $day, $parts) !== 1
            || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])
        ) {
            throw new InvalidPreviewVisitException(
                InvalidPreviewVisitException::DAY,
                'A day is a date of the calendar, as YYYY-MM-DD.'
            );
        }
        $copy = clone $this;
        $copy->customerGroupId = $customerGroupId;
        $copy->day = $day;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getCustomerGroupId(): int
    {
        return $this->customerGroupId;
    }

    /**
     * @inheritDoc
     */
    public function getDay(): string
    {
        return $this->day;
    }
}
