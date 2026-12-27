<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api\Exception;

/**
 * A fact cannot be written into a signed address; it names the fact
 *
 * @api
 */
class InvalidPreviewFactException extends \InvalidArgumentException
{
    /**
     * @param string $fact the name of the fact in the address
     * @param string $message for the log, not for a person
     */
    public function __construct(private readonly string $fact, string $message)
    {
        parent::__construct($message);
    }

    /**
     * Get the name of the fact that is refused
     *
     * @return string
     */
    public function getFact(): string
    {
        return $this->fact;
    }
}
