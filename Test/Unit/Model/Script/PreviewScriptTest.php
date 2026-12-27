<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Test\Unit\Model\Script;

use Hryvinskyi\StorefrontPreview\Model\Script\PreviewScript;
use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use PHPUnit\Framework\TestCase;

/**
 * What a page of a preview prints for its script, under the attribute names the consumer gives
 */
class PreviewScriptTest extends TestCase
{
    public function testTheScriptIsAFileRunAfterThePageThatIsToldTheEditorsOrigin(): void
    {
        $renderer = $this->createMock(AssetRendererInterface::class);
        $renderer->expects(self::once())
            ->method('renderScript')
            ->with(
                'Sample_Module::js/frame.js',
                AssetRendererInterface::RENDER_EXTERNAL,
                AssetRendererInterface::LOAD_DEFER,
                AssetRendererInterface::PRELOAD_DISABLED,
                [],
                ['attributes' => ['data-sample-editor' => 'https://admin.test']]
            )
            ->willReturn('[the script]');

        self::assertSame(
            '[the script]',
            (new PreviewScript($renderer, new JsonHexTag()))
                ->scriptTag('Sample_Module::js/frame.js', 'data-sample-editor', 'https://admin.test')
        );
    }

    public function testTheSettingsArePrintedAsDataThatCannotCloseItsElement(): void
    {
        $script = new PreviewScript($this->createStub(AssetRendererInterface::class), new JsonHexTag());

        self::assertSame(
            '<script type="application/json" data-sample-preview>{"editorOrigin":"https:\/\/admin.test",'
                . '"fragmentAddress":"https:\/\/shop.test\/part?sig=0f","expired":true,'
                . '"word":"\u003C\/script\u003E"}</script>',
            $script->settingsTag(
                'data-sample-preview',
                'https://admin.test',
                'https://shop.test/part?sig=0f',
                true,
                ['word' => '</script>']
            )
        );
    }
}
