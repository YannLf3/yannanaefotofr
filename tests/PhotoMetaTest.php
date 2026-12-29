<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Photo;
use PHPUnit\Framework\TestCase;

final class PhotoMetaTest extends TestCase
{
    public function testTitleKeepsThePlaceAndCutsAtAWord(): void
    {
        self::assertSame('Paysage enneigé — Station des 2 Alpes', Photo::metaTitle('Paysage enneigé', 'Station des 2 Alpes', 'Mon site'));
        self::assertSame('Arc-en-ciel — Mon site', Photo::metaTitle('Arc-en-ciel', '', 'Mon site'));

        $long = Photo::metaTitle('Refuge isolé sur un éperon herbeux au pied d’immenses parois rocheuses', 'Refuge XII Apostoli, Dolomites de Brenta', 'Mon site');
        self::assertStringEndsWith('… — Refuge XII Apostoli, Dolomites de Brenta', $long);
        self::assertLessThanOrEqual(68, mb_strlen($long));
    }

    public function testDescriptionJoinsWhatIsKnownWithoutRepeating(): void
    {
        self::assertSame('Arc-en-ciel.', Photo::metaDescription('Arc-en-ciel', 'Arc-en-ciel', '', ''));
        self::assertSame(
            'Quel vent ! Lac au matin. Lac de Nambino, mai 2026.',
            Photo::metaDescription('Lac au matin', 'Quel vent !', 'Lac de Nambino', 'mai 2026'),
        );
        self::assertLessThanOrEqual(160, mb_strlen(Photo::metaDescription(str_repeat('montagne ', 40), '', '', '')));
    }

    public function testCutNeverSplitsAWord(): void
    {
        self::assertSame('abc def', cut('abc def', 7));
        self::assertSame('abc def…', cut('abc def ghi', 8));
        self::assertSame('abc…', cut('abc defgh', 8));
    }
}
