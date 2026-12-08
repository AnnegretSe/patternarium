<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Normalizer;
use PDO;
use Pdo\Sqlite;

/**
 * Case-insensitive matching that knows umlauts and ß: SQLite's own lower() and LIKE fold
 * ASCII only. fold() is registered as an SQL function on every SQLite connection.
 */
final class SearchText
{
    public const SQL_FUNCTION = 'fold';

    /** Unicode case folding: "Ärmel" → "ärmel", "Straße" → "strasse". */
    public static function fold(?string $text): string
    {
        $text = (string) $text;
        $text = Normalizer::normalize($text, Normalizer::FORM_C) ?: $text;

        return mb_convert_case($text, MB_CASE_FOLD, 'UTF-8');
    }

    /**
     * The words of a search input, folded; blank input gives none.
     *
     * @return list<string>
     */
    public static function terms(string $input): array
    {
        return array_values(array_filter(
            preg_split('/\s+/u', self::fold(trim($input))) ?: [],
            fn (string $word) => $word !== '',
        ));
    }

    /** A LIKE pattern "contains $term", with % and _ taken literally (ESCAPE '\'). */
    public static function containsPattern(string $term): string
    {
        return '%'.addcslashes($term, '\\%_').'%';
    }

    public static function register(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'sqlite') {
            return;
        }
        $pdo = $connection->getPdo();
        $fold = fn (?string $text) => self::fold($text);

        if ($pdo instanceof Sqlite) {
            $pdo->createFunction(self::SQL_FUNCTION, $fold, 1, Sqlite::DETERMINISTIC);
        } else {
            $pdo->sqliteCreateFunction(self::SQL_FUNCTION, $fold, 1, PDO::SQLITE_DETERMINISTIC);
        }
    }
}
