<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Script;

use Hryvinskyi\StorefrontPreview\Api\PreviewScriptFactoryInterface;
use Hryvinskyi\StorefrontPreview\Api\PreviewScriptInterface;
use Magento\Framework\Serialize\SerializerInterface;

/**
 * The typed factory of preview scripts, delegating to the factory Magento generates for the class
 */
class PreviewScriptFactoryAdapter implements PreviewScriptFactoryInterface
{
    /**
     * @param PreviewScriptFactory $generated Factory Magento generates for preview scripts
     */
    public function __construct(private readonly PreviewScriptFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(SerializerInterface $serializer): PreviewScriptInterface
    {
        return $this->generated->create(['serializer' => $serializer]);
    }
}
