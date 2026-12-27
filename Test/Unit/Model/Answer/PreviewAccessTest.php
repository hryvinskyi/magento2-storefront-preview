<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Test\Unit\Model\Answer;

use Hryvinskyi\StorefrontPreview\Api\Data\SignedPreviewInterface;
use Hryvinskyi\StorefrontPreview\Model\Address\SignedPreview;
use Hryvinskyi\StorefrontPreview\Model\Answer\PreviewAccess;
use Hryvinskyi\StorefrontPreview\Model\Answer\PreviewHeaders;
use Hryvinskyi\StorefrontPreview\Model\Draft\KeptDrafts;
use Hryvinskyi\StorefrontPreview\Test\Unit\Fake\ApplicationCacheFake;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\HTTP\PhpEnvironment\Response;
use Magento\Framework\Math\Random;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

/**
 * What a preview answers: not found, with no body, where the address is not signed; gone, with no body, once the draft
 * is no longer kept; what the consumer drew otherwise. Every answer is kept by nobody, indexed by no search engine,
 * read as nothing but what it says it is and tells no referrer.
 */
class PreviewAccessTest extends TestCase
{
    private const TYPE = 'sample';
    private const SUBJECT = 7;
    private const HEADERS = [
        'X-Robots-Tag' => 'noindex',
        'Referrer-Policy' => 'no-referrer',
        'Cache-Control' => 'must-revalidate, no-cache, no-store',
        'Pragma' => 'no-cache',
        'X-Content-Type-Options' => 'nosniff',
    ];

    public function testADraftIsDrawnWhileItIsKeptAndIsGoneAfterwards(): void
    {
        $cache = new ApplicationCacheFake();
        $drafts = new KeptDrafts($cache, new Json(), new Random());
        $token = $drafts->keep(self::TYPE, self::SUBJECT, 'Bags');
        $draw = static function (SignedPreviewInterface $preview) use ($drafts, $token): ?Raw {
            $text = $drafts->textOf(self::TYPE, $preview->getSubjectId(), $token);

            return $text === null ? null : (new Raw())->setContents($text);
        };
        $signed = (new SignedPreview())->withPreview(self::SUBJECT, 1, 'https://admin.test', null, []);

        $kept = $this->answered($signed, $draw);
        $cache->passes(901);
        $gone = $this->answered($signed, $draw);

        self::assertSame(
            [
                'kept' => ['status' => 200, 'body' => 'Bags', 'headers' => self::HEADERS],
                'gone' => ['status' => 410, 'body' => '', 'headers' => self::HEADERS],
            ],
            ['kept' => $kept, 'gone' => $gone]
        );
    }

    public function testAnAddressThatIsNotSignedIsNotFoundAndNothingIsDrawnForIt(): void
    {
        $draw = static fn (): Raw => throw new \LogicException('Drawn for an address that is not signed.');

        self::assertSame(
            ['status' => 404, 'body' => '', 'headers' => self::HEADERS],
            $this->answered(null, $draw)
        );
    }

    /**
     * The answer as a browser receives it
     *
     * @param SignedPreviewInterface|null $signed
     * @param callable(SignedPreviewInterface): ?Raw $draw
     * @return array{status: int, body: string, headers: array<string, string>}
     */
    private function answered(?SignedPreviewInterface $signed, callable $draw): array
    {
        $results = $this->createStub(ResultFactory::class);
        $results->method('create')->willReturnCallback(static fn (): Raw => new Raw());
        $response = new Response();

        (new PreviewAccess($results, new PreviewHeaders()))->answer($signed, $draw)->renderResult($response);

        $headers = [];
        foreach (array_keys(self::HEADERS) as $name) {
            $header = $response->getHeader($name);
            $headers[$name] = $header instanceof HeaderInterface ? $header->getFieldValue() : '';
        }

        return [
            'status' => $response->getHttpResponseCode(),
            'body' => (string)$response->getBody(),
            'headers' => $headers,
        ];
    }
}
