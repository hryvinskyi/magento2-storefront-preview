<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api\Exception;

/**
 * The shop's cache did not take a draft, or did not let go of the one it replaces; the draft before is still readable
 *
 * @api
 */
class DraftNotKeptException extends \RuntimeException
{
}
