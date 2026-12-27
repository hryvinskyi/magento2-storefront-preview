<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Script;

use Hryvinskyi\StorefrontPreview\Api\PreviewScriptInterface;
use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Magento\Framework\Serialize\SerializerInterface;

/**
 * The script of a preview, printed by the renderer of the shop's assets
 *
 * It is a file of its own rather than inline: a preview is answered anew for every request, and the browser keeps the
 * file for all of them.
 */
class PreviewScript implements PreviewScriptInterface
{
    /**
     * @param AssetRendererInterface $renderer
     * @param SerializerInterface $serializer A serializer that escapes `<` and `>`, so no value can close the element
     */
    public function __construct(
        private readonly AssetRendererInterface $renderer,
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * @inheritDoc
     */
    public function settingsTag(
        string $attribute,
        string $editorOrigin,
        ?string $fragmentAddress,
        bool $expired,
        array $own = []
    ): string {
        $settings = [
            'editorOrigin' => $editorOrigin,
            'fragmentAddress' => $fragmentAddress,
            'expired' => $expired,
        ] + $own;

        return '<script type="application/json" ' . $attribute . '>'
            . $this->serializer->serialize($settings)
            . '</script>';
    }

    /**
     * @inheritDoc
     */
    public function scriptTag(string $fileId, string $originAttribute, string $editorOrigin): string
    {
        return $this->renderer->renderScript(
            $fileId,
            AssetRendererInterface::RENDER_EXTERNAL,
            AssetRendererInterface::LOAD_DEFER,
            AssetRendererInterface::PRELOAD_DISABLED,
            [],
            ['attributes' => [$originAttribute => $editorOrigin]]
        );
    }
}
