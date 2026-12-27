<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Slug;
use App\Models\Photo;
use PHPUnit\Framework\TestCase;

final class PhotoSlugTest extends TestCase
{
    public function testSlugStartsWithIdAndStaysShortAndValid(): void
    {
        self::assertSame('42-lac-au-matin', Photo::slugFor(42, 'Lac au matin'));
        self::assertSame('7', Photo::slugFor(7, '…'));
        $long = Photo::slugFor(3, str_repeat('montagne enneigée ', 20));
        self::assertLessThanOrEqual(62, strlen($long));
        self::assertTrue(Slug::valid($long));
    }
}
