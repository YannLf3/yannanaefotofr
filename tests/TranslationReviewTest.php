<?php

declare(strict_types=1);

namespace Tests;

use App\Models\TranslationReview;
use PHPUnit\Framework\TestCase;

final class TranslationReviewTest extends TestCase
{
    public function testHashFollowsTextsOnly(): void
    {
        $hash = TranslationReview::hash(['title' => 'Lac', 'excerpt' => null]);

        self::assertSame($hash, TranslationReview::hash(['excerpt' => '', 'title' => 'Lac']));
        self::assertNotSame($hash, TranslationReview::hash(['title' => 'Lacs', 'excerpt' => null]));
    }

    public function testSectionJsonIgnoresKeyOrderAndNewEmptyFields(): void
    {
        self::assertSame(
            TranslationReview::hash(['content' => '{"title":"A","body":"B"}']),
            TranslationReview::hash(['content' => '{"body":"B","title":"A","nouveau":""}']),
        );
    }
}
