<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Test\Unit\Model\Draft;

use Hryvinskyi\StorefrontPreview\Api\Exception\DraftNotKeptException;
use Hryvinskyi\StorefrontPreview\Model\Draft\KeptDrafts;
use Hryvinskyi\StorefrontPreview\Test\Unit\Fake\ApplicationCacheFake;
use Magento\Framework\Math\Random;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A draft on the editor's screen is kept for fifteen minutes under a token, and read back only for the subject it was
 * kept for
 *
 * A keep that names the token it replaces removes that token when it was kept for the same subject, so a person typing
 * holds one entry rather than one for every pause; a token of another subject is left alone.
 */
class KeptDraftsTest extends TestCase
{
    private const TYPE = 'sample';
    private const SUBJECT = 7;
    private const FIFTEEN_MINUTES = 900;

    /**
     * @var ApplicationCacheFake
     */
    private ApplicationCacheFake $cache;

    protected function setUp(): void
    {
        $this->cache = new ApplicationCacheFake();
    }

    public function testANewerDraftOfASubjectTakesThePlaceOfTheOneBefore(): void
    {
        $drafts = $this->drafts();
        $first = $drafts->keep(self::TYPE, self::SUBJECT, 'Bags');
        $before = $drafts->textOf(self::TYPE, self::SUBJECT, $first);

        $second = $drafts->keep(self::TYPE, self::SUBJECT, 'Luggage', $first);

        self::assertSame(
            ['before' => 'Bags', 'the old token' => null, 'the new token' => 'Luggage', 'entries' => 1],
            [
                'before' => $before,
                'the old token' => $drafts->textOf(self::TYPE, self::SUBJECT, $first),
                'the new token' => $drafts->textOf(self::TYPE, self::SUBJECT, $second),
                'entries' => count($this->cache->entries()),
            ]
        );
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function otherSubjects(): array
    {
        return [
            'another subject of the same type' => [self::TYPE, 8],
            'the same number of another type' => ['another', self::SUBJECT],
        ];
    }

    #[DataProvider('otherSubjects')]
    public function testATokenOfAnotherSubjectReadsNothingAndIsNotReplaced(string $type, int $subject): void
    {
        $drafts = $this->drafts();
        $token = $drafts->keep(self::TYPE, self::SUBJECT, 'Bags');

        $drafts->keep($type, $subject, 'Luggage', $token);

        self::assertSame(
            ['for the other' => null, 'for its own' => 'Bags'],
            [
                'for the other' => $drafts->textOf($type, $subject, $token),
                'for its own' => $drafts->textOf(self::TYPE, self::SUBJECT, $token),
            ]
        );
    }

    public function testAKeptDraftIsReadForFifteenMinutesAndNotAfter(): void
    {
        $drafts = $this->drafts();
        $token = $drafts->keep(self::TYPE, self::SUBJECT, 'Bags');

        $this->cache->passes(self::FIFTEEN_MINUTES);
        $lastMoment = $drafts->textOf(self::TYPE, self::SUBJECT, $token);
        $this->cache->passes(1);

        self::assertSame(['Bags', null], [$lastMoment, $drafts->textOf(self::TYPE, self::SUBJECT, $token)]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignTokens(): array
    {
        return [
            'a token nobody was handed' => [str_repeat('0f', 32)],
            'a text that is no token, which the cache would refuse as an id' => ['../../sample_7'],
        ];
    }

    #[DataProvider('foreignTokens')]
    public function testATokenNobodyWasHandedReadsNothing(string $token): void
    {
        $drafts = $this->drafts();
        $drafts->keep(self::TYPE, self::SUBJECT, 'Bags');

        self::assertNull($drafts->textOf(self::TYPE, self::SUBJECT, $token));
    }

    public function testAFailedWriteReportsFailureAndLeavesTheDraftBeforeReadable(): void
    {
        $drafts = $this->drafts();
        $first = $drafts->keep(self::TYPE, self::SUBJECT, 'Bags');
        $this->cache->acceptWrites = false;

        self::assertSame(
            ['refused' => true, 'the draft before' => 'Bags'],
            [
                'refused' => $this->isRefused($drafts, $first),
                'the draft before' => $drafts->textOf(self::TYPE, self::SUBJECT, $first),
            ]
        );
    }

    /**
     * @return array<string, array{bool, bool, string|null, int}> Whether the entry disappears all the same, whether the
     *         newer draft is refused, what the token before reads, and how many entries are held
     */
    public static function failedRemovals(): array
    {
        return [
            'the draft before is gone all the same' => [true, false, null, 1],
            'the draft before is still there' => [false, true, 'Bags', 1],
        ];
    }

    #[DataProvider('failedRemovals')]
    public function testAFailedRemovalAllowsTheNewerDraftOnlyWhenTheOneBeforeIsGone(
        bool $disappears,
        bool $refused,
        ?string $before,
        int $held
    ): void {
        $drafts = $this->drafts();
        $first = $drafts->keep(self::TYPE, self::SUBJECT, 'Bags');
        $this->cache->failNextRemoval(entryDisappears: $disappears);

        self::assertSame(
            ['refused' => $refused, 'the draft before' => $before, 'entries' => $held],
            [
                'refused' => $this->isRefused($drafts, $first),
                'the draft before' => $drafts->textOf(self::TYPE, self::SUBJECT, $first),
                'entries' => count($this->cache->entries()),
            ]
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function damagedEntries(): array
    {
        return [
            'not JSON' => ['Bags'],
            'JSON of another form' => ['{"type":"sample","subject":7}'],
        ];
    }

    #[DataProvider('damagedEntries')]
    public function testAnEntryThatNoLongerReadsAnswersNothing(string $entry): void
    {
        $drafts = $this->drafts();
        $token = $drafts->keep(self::TYPE, self::SUBJECT, 'Bags');
        $this->cache->overwrite((string)array_key_first($this->cache->entries()), $entry);

        self::assertNull($drafts->textOf(self::TYPE, self::SUBJECT, $token));
    }

    /**
     * Whether a newer draft is refused
     */
    private function isRefused(KeptDrafts $drafts, string $replacing): bool
    {
        try {
            $drafts->keep(self::TYPE, self::SUBJECT, 'Luggage', $replacing);
        } catch (DraftNotKeptException) {
            return true;
        }

        return false;
    }

    private function drafts(): KeptDrafts
    {
        return new KeptDrafts($this->cache, new Json(), new Random());
    }
}
