<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api\Exception;

/**
 * Nobody can visit the shop as asked; it names the fact that is wrong, so an editor can mark the field it came from
 *
 * @api
 */
class InvalidPreviewVisitException extends \InvalidArgumentException
{
    public const CUSTOMER_GROUP = 'customerGroupId';
    public const DAY = 'day';

    /**
     * @param string $fact one of the constants of this class
     * @param string $message for the log, not for a person
     */
    public function __construct(private readonly string $fact, string $message)
    {
        parent::__construct($message);
    }

    /**
     * Get the name of the fact that is wrong
     *
     * @return string
     */
    public function getFact(): string
    {
        return $this->fact;
    }
}
