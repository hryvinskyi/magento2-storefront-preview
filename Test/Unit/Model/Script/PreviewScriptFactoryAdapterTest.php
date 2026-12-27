<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Test\Unit\Model\Script;

use Hryvinskyi\StorefrontPreview\Model\Script\PreviewScript;
use Hryvinskyi\StorefrontPreview\Model\Script\PreviewScriptFactory;
use Hryvinskyi\StorefrontPreview\Model\Script\PreviewScriptFactoryAdapter;
use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\Serialize\SerializerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A consumer may have its settings printed by a serializer of its own, in place of the one the block is set up with
 */
class PreviewScriptFactoryAdapterTest extends TestCase
{
    public function testTheSettingsArePrintedByTheSerializerTheConsumerNames(): void
    {
        $renderer = $this->createStub(AssetRendererInterface::class);
        $generated = $this->createStub(PreviewScriptFactory::class);
        // As the shop's own factory does: an argument nobody gives is the one the block is set up with
        $generated->method('create')->willReturnCallback(
            static function (array $data = []) use ($renderer): PreviewScript {
                $serializer = $data['serializer'] ?? new JsonHexTag();
                self::assertInstanceOf(SerializerInterface::class, $serializer);

                return new PreviewScript($renderer, $serializer);
            }
        );
        $own = $this->createConfiguredStub(SerializerInterface::class, ['serialize' => '[printed by the consumer]']);

        self::assertSame(
            '<script type="application/json" data-sample-preview>[printed by the consumer]</script>',
            (new PreviewScriptFactoryAdapter($generated))
                ->create($own)
                ->settingsTag('data-sample-preview', 'https://admin.test', null, false)
        );
    }
}
