<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Test\Integration\Model;

use Hryvinskyi\StorefrontPreview\Api\KeptDraftsInterface;
use Hryvinskyi\StorefrontPreview\Api\PreviewVisitFactoryInterface;
use Hryvinskyi\StorefrontPreview\Api\SignedAddressFactoryInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The preview as a consumer takes it from the shop: drafts in the shop's own cache, and addresses of its storefront
 */
class ConsumerPreviewTest extends TestCase
{
    public function testADraftInTheShopsCacheIsReadByItsOwnSubjectTypeAlone(): void
    {
        $drafts = $this->objects()->get(KeptDraftsInterface::class);
        self::assertInstanceOf(KeptDraftsInterface::class, $drafts);

        $token = $drafts->keep('sample_banner', 0, '{"title":"Літо"}');

        self::assertSame(
            ['its own type' => '{"title":"Літо"}', 'another type' => null],
            [
                'its own type' => $drafts->textOf('sample_banner', 0, $token),
                'another type' => $drafts->textOf('sample_popup', 0, $token),
            ]
        );
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testAnAddressWrittenInTheAdminLeadsToTheStorefrontAndIsReadThere(): void
    {
        $signers = $this->objects()->get(SignedAddressFactoryInterface::class);
        self::assertInstanceOf(SignedAddressFactoryInterface::class, $signers);
        $visits = $this->objects()->get(PreviewVisitFactoryInterface::class);
        self::assertInstanceOf(PreviewVisitFactoryInterface::class, $visits);
        $signer = $signers->create('sample/preview/index', 'banner', ['item']);

        $url = $signer->urlOf(5, 1, 'https://admin.test', $visits->create(0, '2026-12-24'), ['item' => '3']);

        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        $request = $this->objects()->create(Http::class);
        self::assertInstanceOf(Http::class, $request);
        $request->setParams($query);
        $read = $signer->read($request, 1);
        self::assertSame(
            [
                'path' => '/index.php/sample/preview/index/',
                'subject' => 5,
                'day' => '2026-12-24',
                'facts' => ['item' => '3'],
            ],
            [
                'path' => parse_url($url, PHP_URL_PATH),
                'subject' => $read?->getSubjectId(),
                'day' => $read?->getVisit()?->getDay(),
                'facts' => $read?->getFacts(),
            ]
        );
    }

    private function objects(): ObjectManagerInterface
    {
        return Bootstrap::getObjectManager();
    }
}
