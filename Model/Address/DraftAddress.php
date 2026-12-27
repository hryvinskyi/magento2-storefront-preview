<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Address;

use Hryvinskyi\StorefrontPreview\Api\DraftAddressInterface;
use Magento\Framework\App\RequestInterface;

/**
 * The token of a kept draft as a parameter of the query
 */
class DraftAddress implements DraftAddressInterface
{
    /**
     * The parameter; the frame's script reads and writes the same one
     */
    public const PARAMETER = 'draft';

    /**
     * @inheritDoc
     */
    public function withDraft(string $address, string $token): string
    {
        return $address . (str_contains($address, '?') ? '&' : '?')
            . self::PARAMETER . '=' . rawurlencode($token);
    }

    /**
     * @inheritDoc
     */
    public function draftOf(RequestInterface $request): ?string
    {
        $token = $request->getParam(self::PARAMETER);

        return is_string($token) && $token !== '' ? $token : null;
    }
}
