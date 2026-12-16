<?php

namespace Tests\Unit;

use App\Models\Card;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CardUidNormalizationTest extends TestCase
{
    #[DataProvider('uidExamples')]
    public function test_uid_is_normalized(
        string $input,
        string $expected
    ): void {
        $this->assertSame(
            $expected,
            Card::normalizeUid($input)
        );
    }

    public static function uidExamples(): array
    {
        return [
            ['73 e7-E8:fc', '73E7E8FC'],
            ['73:e7:e8:fc', '73E7E8FC'],
            ['73E7E8FC', '73E7E8FC'],
            ['a1-b2 c3 d4', 'A1B2C3D4'],
        ];
    }
}