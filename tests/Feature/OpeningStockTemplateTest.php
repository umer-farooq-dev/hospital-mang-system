<?php

namespace Tests\Feature;

use App\Utils\DataImport;
use Tests\TestCase;

class OpeningStockTemplateTest extends TestCase
{
    public function test_lines_without_quantity_are_skipped(): void
    {
        $titles = DataImport::template('opening_stock');
        $line = fn (string $name, string $qty) => array_combine($titles, array_map(fn ($t) => match ($t) {
            DataImport::label('medicine') => $name, DataImport::label('quantity') => $qty, default => '',
        }, $titles));
        [$mapped] = (new DataImport('opening_stock', []))->map([$line('A', ''), $line('B', '0'), $line('C', '4')]);
        $this->assertSame(['C'], array_column($mapped, 'medicine'));
    }
}
