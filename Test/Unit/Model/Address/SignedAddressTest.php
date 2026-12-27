<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Test\Unit\Model\Address;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\StorefrontPreview\Api\Data\PreviewVisitInterface;
use Hryvinskyi\StorefrontPreview\Api\Data\SignedPreviewInterface;
use Hryvinskyi\StorefrontPreview\Api\Exception\InvalidPreviewFactException;
use Hryvinskyi\StorefrontPreview\Api\PreviewVisitFactoryInterface;
use Hryvinskyi\StorefrontPreview\Model\Address\DraftAddress;
use Hryvinskyi\StorefrontPreview\Model\Address\SignedAddress;
use Hryvinskyi\StorefrontPreview\Model\Address\SignedPreview;
use Hryvinskyi\StorefrontPreview\Model\Address\SignedPreviewFactoryInterface;
use Hryvinskyi\StorefrontPreview\Model\Visit\PreviewVisit;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The address a draft is previewed at: only an address this installation signed, whose life is not over and whose
 * store view is the one being answered, is read, and it is read as exactly what was written into it
 *
 * @phpstan-type Read array{
 *     subject: int,
 *     store: int,
 *     origin: string,
 *     visit: array{int, string}|null,
 *     facts: array<string, string>
 * }
 */
class SignedAddressTest extends TestCase
{
    private const KEY = 'the key of this installation';
    private const LIFETIME = 600;
    private const WRITTEN_AT = 1800000000;
    private const SUBJECT = 7;
    private const STORE = 3;
    private const ORIGIN = 'https://admin.shop.test:8443';
    private const FACTS = ['page' => 'category', 'cms' => 'about-us/team'];
    private const SECOND_ROUTE = 'sample/preview/part';

    /**
     * What a forgery puts in the field it changes, where the value is not a text of its own
     */
    private const AS_A_LIST = '{a list}';
    private const OF_ANOTHER_INSTALLATION = '{another installation}';

    /**
     * @return array<string, array{int, array{int, string}|null, array<string, string>}>
     */
    public static function previews(): array
    {
        return [
            'a visit and facts of the consumer' => [self::SUBJECT, [2, '2026-12-24'], self::FACTS],
            'a subject not saved yet, for no visit and with no fact' => [0, null, []],
        ];
    }

    /**
     * @param array{int, string}|null $visit
     * @param array<string, string> $facts
     */
    #[DataProvider('previews')]
    public function testWhatIsWrittenIntoAnAddressIsReadBack(int $subject, ?array $visit, array $facts): void
    {
        $address = $this->address();

        $url = $address->urlOf(
            $subject,
            self::STORE,
            self::ORIGIN,
            $visit === null ? null : $this->visit(...$visit),
            $facts
        );

        self::assertSame(
            [
                'subject' => $subject,
                'store' => self::STORE,
                'origin' => self::ORIGIN,
                'visit' => $visit,
                'facts' => $facts,
            ],
            $this->read($address->read($this->requestOf($url), self::STORE))
        );
    }

    public function testTheSignatureCoversTheFactsInOneFixedOrderSoAddressesWrittenEarlierStayValid(): void
    {
        $query = $this->queryOf($this->written());

        self::assertSame(
            hash_hmac(
                'sha256',
                "item=7\nstore=3\norigin=https://admin.shop.test:8443\nuntil=1800000600\ngroup=2\nday=2026-12-24\n"
                    . "page=category\ncat=\ncms=about-us/team",
                self::KEY
            ),
            $query['sig'] ?? null
        );
    }

    /**
     * Each way an address can fail to be one this installation wrote
     *
     * @return array<string, array{string, string|null, int}> The query field to change, what to put in it (null takes
     *         it out), and the store view the altered address is asked for, so that only the signature can refuse it
     */
    public static function forgeries(): array
    {
        return [
            'the subject changed' => ['item', '8', self::STORE],
            'the store view changed' => ['store', '4', 4],
            'the editor\'s origin changed' => ['origin', 'https://evil.test', self::STORE],
            'the end of its life changed' => ['until', '1900000000', self::STORE],
            'the customer group changed' => ['group', '1', self::STORE],
            'the day changed' => ['day', '2026-12-25', self::STORE],
            'a fact of the consumer changed' => ['page', 'home', self::STORE],
            'a fact taken out' => ['cms', null, self::STORE],
            'a fact added' => ['cat', '20', self::STORE],
            'a fact given as a list' => ['cat', self::AS_A_LIST, self::STORE],
            'no signature' => ['sig', null, self::STORE],
            'the signature of another installation' => ['sig', self::OF_ANOTHER_INSTALLATION, self::STORE],
        ];
    }

    #[DataProvider('forgeries')]
    public function testAnAddressChangedAfterItWasSignedIsRefused(string $field, ?string $value, int $store): void
    {
        $query = $this->queryOf($this->written());
        self::assertNotNull($this->address()->read($this->requestWith($query), self::STORE));

        $forged = $this->forged($query, $field, $value);

        self::assertNull($this->address()->read($this->requestWith($forged), $store));
    }

    public function testAnAddressIsReadUntilTheLastInstantOfItsLifeAndNotAfter(): void
    {
        $request = $this->requestOf($this->written());

        self::assertSame(
            ['the last instant' => true, 'a second later' => false],
            [
                'the last instant' => $this->addressAt(self::WRITTEN_AT + self::LIFETIME)
                    ->read($request, self::STORE) !== null,
                'a second later' => $this->addressAt(self::WRITTEN_AT + self::LIFETIME + 1)
                    ->read($request, self::STORE) !== null,
            ]
        );
    }

    public function testAnAddressOfAnotherStoreViewThanTheOneAnsweringIsRefused(): void
    {
        self::assertNull($this->address()->read($this->requestOf($this->written()), 4));
    }

    /**
     * What is signed and still names no editor or no subject
     *
     * @return array<string, array{int, string}>
     */
    public static function nothingToPreview(): array
    {
        return [
            'an origin that names no host' => [self::SUBJECT, '*'],
            'an address where an origin belongs' => [self::SUBJECT, 'https://admin.shop.test/path'],
            'an origin longer than a host may be' => [self::SUBJECT, 'https://' . str_repeat('a', 248)],
            'a subject below zero' => [-1, self::ORIGIN],
        ];
    }

    #[DataProvider('nothingToPreview')]
    public function testASignedAddressThatNamesNoEditorOrNoSubjectIsRefused(int $subject, string $origin): void
    {
        $address = $this->address();

        self::assertNull(
            $address->read($this->requestOf($address->urlOf($subject, self::STORE, $origin)), self::STORE)
        );
    }

    public function testASignedVisitOfADayThatIsNotInTheCalendarIsRefused(): void
    {
        $visit = $this->createConfiguredStub(PreviewVisitInterface::class, [
            'getCustomerGroupId' => 2,
            'getDay' => '2026-02-30',
        ]);
        $address = $this->address();

        self::assertNull($address->read(
            $this->requestOf($address->urlOf(self::SUBJECT, self::STORE, self::ORIGIN, $visit)),
            self::STORE
        ));
    }

    /**
     * @return array<string, array{string, array<string, string>, string}>
     */
    public static function factsOverLines(): array
    {
        return [
            'in a fact of the consumer' => [self::ORIGIN, ['page' => "home\ncat=20"], 'page'],
            'in the editor\'s origin' => ["https://admin.test\nuntil=1900000000", [], 'origin'],
        ];
    }

    /**
     * @param array<string, string> $facts
     */
    #[DataProvider('factsOverLines')]
    public function testAFactWithALineBreakIsRefusedBeforeItIsSigned(string $origin, array $facts, string $named): void
    {
        self::assertSame($named, $this->refusedFact($origin, $facts));
    }

    public function testAFactTheConsumerDidNotNameIsRefusedRatherThanLeftUnsigned(): void
    {
        self::assertSame('colour', $this->refusedFact(self::ORIGIN, ['colour' => 'red']));
    }

    public function testAConsumerCannotGiveAFactANameTheAddressUsesItself(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->address(factNames: ['page', 'draft']);
    }

    public function testASecondRouteCarriesTheSameSignedFactsAndNoDraft(): void
    {
        $address = $this->address();
        $page = $this->written();
        $asked = $this->requestOf($address->withDraft($page, str_repeat('0f', 32)));

        $second = $address->urlAt(self::SECOND_ROUTE, $asked, self::STORE);

        self::assertIsString($second);
        self::assertSame(
            ['route' => '/' . self::SECOND_ROUTE . '/', 'query' => $this->queryOf($page)],
            ['route' => parse_url($second, PHP_URL_PATH), 'query' => $this->queryOf($second)]
        );
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function refusedRequests(): array
    {
        return [
            'one that is not signed' => ['8', self::STORE],
            'a signed one that another store view answers' => ['7', 4],
        ];
    }

    #[DataProvider('refusedRequests')]
    public function testARefusedRequestLeadsToNoSecondRoute(string $subject, int $answeringStore): void
    {
        $asked = $this->requestWith($this->forged($this->queryOf($this->written()), 'item', $subject));

        self::assertNull($this->address()->urlAt(self::SECOND_ROUTE, $asked, $answeringStore));
    }

    public function testADraftAddedToASignedAddressIsReadFromItAndLeavesItSigned(): void
    {
        $address = $this->address();
        $token = str_repeat('0f', 32);

        $asked = $this->requestOf($address->withDraft($this->written(), $token));

        self::assertSame(
            ['draft' => $token, 'signed' => true],
            ['draft' => $address->draftOf($asked), 'signed' => $address->read($asked, self::STORE) !== null]
        );
    }

    /**
     * An address with a visit and with one fact of the consumer left out
     */
    private function written(string $key = self::KEY): string
    {
        return $this->address($key)->urlOf(
            self::SUBJECT,
            self::STORE,
            self::ORIGIN,
            $this->visit(2, '2026-12-24'),
            self::FACTS
        );
    }

    /**
     * The name of the fact an address is refused for; null when it is written
     *
     * @param array<string, string> $facts
     */
    private function refusedFact(string $origin, array $facts): ?string
    {
        try {
            $this->address()->urlOf(self::SUBJECT, self::STORE, $origin, null, $facts);
        } catch (InvalidPreviewFactException $refusal) {
            return $refusal->getFact();
        }

        return null;
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    private function forged(array $query, string $field, ?string $value): array
    {
        if ($value === null) {
            self::assertArrayHasKey($field, $query);
            unset($query[$field]);

            return $query;
        }
        $query[$field] = match ($value) {
            self::AS_A_LIST => ['20'],
            self::OF_ANOTHER_INSTALLATION => $this->queryOf($this->written('another key'))['sig'] ?? '',
            default => $value,
        };

        return $query;
    }

    /**
     * What an address says; null when it is refused
     *
     * @return Read|null
     */
    private function read(?SignedPreviewInterface $preview): ?array
    {
        if ($preview === null) {
            return null;
        }
        $visit = $preview->getVisit();

        return [
            'subject' => $preview->getSubjectId(),
            'store' => $preview->getStoreId(),
            'origin' => $preview->getEditorOrigin(),
            'visit' => $visit === null ? null : [$visit->getCustomerGroupId(), $visit->getDay()],
            'facts' => $preview->getFacts(),
        ];
    }

    private function visit(int $customerGroupId, string $day): PreviewVisitInterface
    {
        return (new PreviewVisit())->withVisit($customerGroupId, $day);
    }

    private function addressAt(int $now): SignedAddress
    {
        return $this->address(now: $now);
    }

    /**
     * @param list<string> $factNames
     */
    private function address(
        string $key = self::KEY,
        int $now = self::WRITTEN_AT,
        array $factNames = ['page', 'cat', 'cms']
    ): SignedAddress {
        $urls = $this->createStub(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static function (?string $route = null, ?array $parameters = null): string {
                $query = is_array($parameters['_query'] ?? null) ? $parameters['_query'] : [];

                return 'https://shop.test/' . $route . '/?' . http_build_query($query);
            }
        );
        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(
            static fn (string $data): string => hash_hmac('sha256', $data, $key)
        );
        $clock = $this->createConfiguredStub(UtcClockInterface::class, [
            'now' => new \DateTimeImmutable('@' . $now),
        ]);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($this->createStub(StoreInterface::class));
        $visits = $this->createStub(PreviewVisitFactoryInterface::class);
        $visits->method('create')->willReturnCallback($this->visit(...));
        $previews = $this->createStub(SignedPreviewFactoryInterface::class);
        $previews->method('create')->willReturnCallback((new SignedPreview())->withPreview(...));

        return new SignedAddress(
            $urls,
            $encryptor,
            $clock,
            $stores,
            $visits,
            $previews,
            new DraftAddress(),
            'sample/preview/index',
            'item',
            $factNames,
            self::LIFETIME
        );
    }

    /**
     * The request an address is asked with
     */
    private function requestOf(string $url): RequestInterface
    {
        return $this->requestWith($this->queryOf($url));
    }

    /**
     * @return array<string, mixed>
     */
    private function queryOf(string $url): array
    {
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);

        return array_filter($query, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function requestWith(array $parameters): RequestInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $name, mixed $default = null): mixed => $parameters[$name] ?? $default
        );

        return $request;
    }
}
