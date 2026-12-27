<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Test\Unit\Model\Visit;

use Hryvinskyi\StorefrontPreview\Api\Exception\InvalidPreviewVisitException;
use Hryvinskyi\StorefrontPreview\Model\Visit\PreviewVisit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A visit nobody can make is refused, and the refusal names the fact that is wrong, so an editor can mark its field
 */
class PreviewVisitTest extends TestCase
{
    /**
     * @return array<string, array{int, string, string}>
     */
    public static function impossibleVisits(): array
    {
        return [
            'a customer group below that of a guest' => [
                -1, '2026-12-24', 'customerGroupId',
            ],
            'a day in another form' => [0, '24.12.2026', 'day'],
            'a day that is not in the calendar' => [0, '2026-02-29', 'day'],
        ];
    }

    #[DataProvider('impossibleVisits')]
    public function testAVisitNobodyCanMakeIsRefusedByTheNameOfItsWrongFact(int $group, string $day, string $fact): void
    {
        $named = null;
        try {
            (new PreviewVisit())->withVisit($group, $day);
        } catch (InvalidPreviewVisitException $refusal) {
            $named = $refusal->getFact();
        }

        self::assertSame($fact, $named);
    }
}
