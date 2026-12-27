<?php

namespace App\Utils;

use App\Models\ItemPrice;
use Illuminate\Support\Str;

/**
 * Finds, for each act of the clinic's tariff, the act of an outside price list (e.g. the CNAMU
 * referential) with the closest name. Names are compared word by word, accents and small words ignored.
 */
class TariffMatcher
{
    /** Kinds of acts an outside grid can price (medicines have their own prices). */
    const TYPES = ['charge', 'pathology_test', 'radiology_test'];

    const STOP_WORDS = ['de', 'du', 'des', 'la', 'le', 'les', 'l', 'd', 'et', 'en', 'a', 'au', 'aux', 'par', 'pour', 'un', 'une', 'sur', 'ou', 'dans'];

    /** @return string[] */
    public static function words(string $name): array
    {
        $plain = Str::lower(Str::ascii($name));
        $words = preg_split('/[^a-z0-9]+/', $plain, -1, PREG_SPLIT_NO_EMPTY);
        $words = array_map(fn ($w) => strlen($w) > 3 && str_ends_with($w, 's') ? substr($w, 0, -1) : $w, $words);

        return array_values(array_unique(array_diff($words, self::STOP_WORDS)));
    }

    /** 1 = same words; numbers must agree ("2 doigts" is not "3 doigts"). */
    public static function score(array $a, array $b): float
    {
        if (! $a || ! $b) {
            return 0.0;
        }
        $common = count(array_intersect($a, $b));
        $score = 2 * $common / (count($a) + count($b));
        $numbersA = array_filter($a, 'ctype_digit');
        $numbersB = array_filter($b, 'ctype_digit');
        if ($numbersA != $numbersB && ($numbersA || $numbersB)) {
            $score *= 0.6;
        }
        // "sans résection" is not "avec résection"
        if (in_array('san', $a, true) !== in_array('san', $b, true)) {
            $score *= 0.6;
        }

        return round($score, 3);
    }

    /**
     * @param  array<int, array{name: string, price: float}>  $source
     * @return array<int, array{type: string, id: int, act: string, base: float, source: string, price: float, score: float}>
     */
    public static function match(array $source, float $minimum = 0.6): array
    {
        $sourceWords = [];
        $index = [];
        foreach ($source as $i => $row) {
            $sourceWords[$i] = self::words($row['name']);
            foreach ($sourceWords[$i] as $word) {
                $index[$word][] = $i;
            }
        }
        $matches = [];
        foreach (self::TYPES as $type) {
            [$class, $nameColumn, $priceColumn] = ItemPrice::ITEM_TYPES[$type];
            foreach ($class::query()->get(['id', $nameColumn, $priceColumn]) as $item) {
                $words = self::words((string) $item->{$nameColumn});
                $candidates = [];
                foreach ($words as $word) {
                    foreach (array_slice($index[$word] ?? [], 0, 400) as $i) {
                        $candidates[$i] = true;
                    }
                }
                $best = null;
                foreach (array_keys($candidates) as $i) {
                    $score = self::score($words, $sourceWords[$i]);
                    if (! $best || $score > $best[1] || ($score == $best[1] && strlen($source[$i]['name']) < strlen($source[$best[0]]['name']))) {
                        $best = [$i, $score];
                    }
                }
                if ($best && $best[1] >= $minimum) {
                    $matches[] = ['type' => $type, 'id' => (int) $item->id, 'act' => (string) $item->{$nameColumn}, 'base' => (float) $item->{$priceColumn},
                        'source' => $source[$best[0]]['name'], 'price' => (float) $source[$best[0]]['price'], 'score' => $best[1]];
                }
            }
        }
        usort($matches, fn ($x, $y) => [$y['score'], $x['act']] <=> [$x['score'], $y['act']]);

        return $matches;
    }

    /** Built-in referentials shipped with the software (database/data/referentiels). */
    public static function referentials(): array
    {
        $list = [];
        foreach (glob(database_path('data/referentiels/*.json')) ?: [] as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            if (! empty($data['acts'])) {
                $list[basename($file, '.json')] = $data;
            }
        }

        return $list;
    }

    /** Rows "name;price" (or comma / tab separated) of an uploaded file. */
    public static function readCsv(string $path): array
    {
        $rows = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = mb_convert_encoding($line, 'UTF-8', 'UTF-8, ISO-8859-1');
            $cells = str_getcsv($line, str_contains($line, ';') ? ';' : (str_contains($line, "\t") ? "\t" : ','));
            if (count($cells) < 2) {
                continue;
            }
            $price = (float) str_replace([' ', "\u{a0}", "\u{202f}", ','], ['', '', '', '.'], (string) end($cells));
            $name = trim((string) $cells[0]);
            if ($name !== '' && $price > 0) {
                $rows[] = ['name' => $name, 'price' => $price];
            }
        }

        return $rows;
    }
}
