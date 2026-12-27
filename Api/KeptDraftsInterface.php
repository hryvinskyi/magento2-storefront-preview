<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api;

use Hryvinskyi\StorefrontPreview\Api\Exception\DraftNotKeptException;

/**
 * Drafts that are on an editor's screen and not saved, kept for fifteen minutes so that the storefront can draw them
 *
 * They are kept in the application cache, which holds them whichever cache types are switched off. A token reads only
 * the subject it was given for, by its type and its number.
 *
 * @api
 */
interface KeptDraftsInterface
{
    /**
     * Keep a draft
     *
     * @param string $subjectType the consumer's own name for what it previews
     * @param int $subjectId 0 for one that is not saved yet
     * @param string $text the draft in the consumer's own form, in UTF-8
     * @param string|null $replacing the token of the draft this one takes the place of; a token of another subject is
     *        left alone
     * @return string the token of the draft
     * @throws DraftNotKeptException when the draft is not kept; the one it was to replace is still read
     */
    public function keep(string $subjectType, int $subjectId, string $text, ?string $replacing = null): string;

    /**
     * Get a kept draft
     *
     * @param string $subjectType
     * @param int $subjectId
     * @param string $token
     * @return string|null null when the token is of another subject or the draft is no longer kept
     */
    public function textOf(string $subjectType, int $subjectId, string $token): ?string;
}
