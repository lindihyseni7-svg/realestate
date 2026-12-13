<?php
declare(strict_types=1);

namespace RealEstate\Core;

final class Str
{
    public static function slug(string $text): string
    {
        $map = ['ë' => 'e', 'Ë' => 'e', 'ç' => 'c', 'Ç' => 'c'];
        $text = strtr($text, $map);
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            $text = $converted !== false ? $converted : $text;
        }
        $text = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $text) ?? '');
        return trim(substr($text, 0, 150), '-') ?: 'listing';
    }

    public static function excerpt(?string $text, int $length = 140): string
    {
        $text = trim(preg_replace('/\s+/', ' ', (string) $text) ?? '');
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $length - 1), " ,.;") . '…';
    }
}
