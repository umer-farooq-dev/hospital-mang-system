<?php

namespace Tests\Unit;

use App\Utils\TariffMatcher;
use PHPUnit\Framework\TestCase;

class TariffMatcherTest extends TestCase
{
    public function test_names_are_compared_word_by_word(): void
    {
        $this->assertSame(['echographie', 'abdominale'], TariffMatcher::words('Echographie Abdominale'));
        $this->assertSame(1.0, TariffMatcher::score(TariffMatcher::words('Radiographie du Thorax F/P'), TariffMatcher::words('Radiographie du thorax f/p')));
        // accents, small words and plurals do not count
        $this->assertSame(1.0, TariffMatcher::score(TariffMatcher::words('Créatininémie'), TariffMatcher::words('Creatininemie')));
        $this->assertSame(1.0, TariffMatcher::score(TariffMatcher::words('Lésion des tendons extenseurs'), TariffMatcher::words('Lésion tendon extenseur')));
        // "avec" and "sans" are different acts
        $this->assertLessThan(0.7, TariffMatcher::score(TariffMatcher::words('Hernie étranglée avec résection'), TariffMatcher::words('Hernie étranglée sans résection')));
        // a different number is another act
        $this->assertLessThan(0.7, TariffMatcher::score(TariffMatcher::words('Ténolyse des tendons/2 doigts'), TariffMatcher::words('Ténolyse des tendons/3 doigts')));
    }

    public function test_the_cnamu_referential_is_shipped(): void
    {
        $acts = json_decode((string) file_get_contents(__DIR__.'/../../database/data/referentiels/cnamu_prive_2025.json'), true)['acts'];
        $this->assertCount(1491, $acts);
        $byNumber = array_column($acts, 'price', 'n');
        $this->assertSame(2000, $byNumber[916]); // Pose de voie veineuse
        $this->assertSame(11500, $byNumber[1012]); // Dengue (NS1)
        $this->assertSame(1200000, $byNumber[56]); // Angioplastie 1 stent
    }
}
