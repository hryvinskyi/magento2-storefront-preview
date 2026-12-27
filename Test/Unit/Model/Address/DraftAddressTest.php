<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Test\Unit\Model\Address;

use Hryvinskyi\StorefrontPreview\Model\Address\DraftAddress;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The token of a draft in the address of a page: it joins whatever the address asks for already, and only a text is
 * a token
 */
class DraftAddressTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function addresses(): array
    {
        return [
            'beside what it asks for' => ['https://shop.test/a?b=1', 'https://shop.test/a?b=1&draft=0f'],
            'alone' => ['https://shop.test/a', 'https://shop.test/a?draft=0f'],
        ];
    }

    #[DataProvider('addresses')]
    public function testATokenJoinsTheQueryOfAnAddress(string $address, string $expected): void
    {
        self::assertSame($expected, (new DraftAddress())->withDraft($address, '0f'));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function noTokens(): array
    {
        return [
            'an empty text' => [''],
            'a list' => [['0f']],
        ];
    }

    #[DataProvider('noTokens')]
    public function testARequestWithoutATextForATokenNamesNoDraft(mixed $given): void
    {
        $request = $this->createConfiguredStub(RequestInterface::class, ['getParam' => $given]);

        self::assertNull((new DraftAddress())->draftOf($request));
    }
}
