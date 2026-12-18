<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tenant\Branding;

use App\Tenant\Domain\Branding\AccentColour;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * S02-B02, S02-T09: the frontend test reads the same vectors, so backend and
 * frontend accept and reject the same colours and suggest the same ones.
 */
final class AccentColourTest extends TestCase
{
    /**
     * @param array{hex: string, accessible: bool, dark: string, suggestion?: string} $vector
     */
    #[DataProvider('vectors')]
    public function testSharedVectors(array $vector): void
    {
        $colour = AccentColour::fromHex($vector['hex']);

        self::assertSame($vector['accessible'], $colour->isAccessible());
        self::assertSame($vector['dark'], $colour->darkVariant());
        if (isset($vector['suggestion'])) {
            self::assertSame($vector['suggestion'], $colour->suggestion()->hex);
            self::assertTrue($colour->suggestion()->isAccessible());
        }
    }

    /**
     * @return iterable<string, array{array{hex: string, accessible: bool, dark: string, suggestion?: string}}>
     */
    public static function vectors(): iterable
    {
        /** @var list<array{hex: string, accessible: bool, dark: string, suggestion?: string}> $vectors */
        $vectors = json_decode((string) file_get_contents(\dirname(__DIR__, 3).'/Fixtures/Branding/accent-colours.json'), true, flags: \JSON_THROW_ON_ERROR);
        foreach ($vectors as $vector) {
            yield $vector['hex'] => [$vector];
        }
    }

    public function testContrastMatchesWcag(): void
    {
        self::assertEqualsWithDelta(21.0, AccentColour::contrast('#000000', '#FFFFFF'), 0.01);
        self::assertEqualsWithDelta(4.48, AccentColour::contrast('#777777', '#FFFFFF'), 0.01);
    }

    public function testOklchRoundTrips(): void
    {
        [$lightness, $chroma, $hue] = AccentColour::toOklch('#0F6E8C');

        self::assertSame('#0F6E8C', AccentColour::fromOklch($lightness, $chroma, $hue));
    }

    public function testRejectsMalformedColours(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AccentColour::fromHex('red');
    }
}
