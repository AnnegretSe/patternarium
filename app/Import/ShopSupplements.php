<?php

namespace App\Import;

/**
 * Shop supplements (SPEC: Release 4, Shop-Beiblätter): sheets shops add to a download,
 * such as the EU product safety sheet ("GPSR"). The folder import skips them by default.
 * A supplement is recognised by a keyword from config/import.php (`shop_supplements`) in
 * its filename: as a whole word, or as consecutive words for a phrase ("product
 * information" matches "gpsr-product-information.pdf"). Case and umlauts do not matter.
 */
final class ShopSupplements
{
    public static function is(string $filename): bool
    {
        $words = self::words(pathinfo($filename, PATHINFO_FILENAME));
        foreach (config('import.shop_supplements', []) as $keyword) {
            $phrase = self::words($keyword);
            for ($i = 0; $phrase !== [] && $i + count($phrase) <= count($words); $i++) {
                if (array_slice($words, $i, count($phrase)) === $phrase) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * How many of these files are PDFs that are no shop supplements (ticket 03: "a folder
     * with exactly one PDF is a pattern").
     *
     * @param  list<string>  $filenames
     */
    public static function countPdfs(array $filenames): int
    {
        return count(array_filter(
            $filenames,
            fn (string $name) => strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'pdf' && ! self::is($name),
        ));
    }

    /** @return list<string> lower case, umlauts folded, split at anything but letters and digits */
    private static function words(string $text): array
    {
        $text = strtr(mb_strtolower($text), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);

        return preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
