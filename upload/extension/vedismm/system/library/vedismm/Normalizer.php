<?php

declare(strict_types=1);

namespace VediSMM\OpenCart;

final class Normalizer
{
    public static function checkbox(mixed $value): bool
    {
        return in_array($value, [true, 1, '1'], true);
    }

    public static function text(mixed $value): string
    {
        $text = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('~<(?:br|/p|/div|/li)\b[^>]*>~i', ' ', $text) ?? $text;
        $text = strip_tags($text);
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    public static function nullableUrl(mixed $value): ?string
    {
        $url = trim((string) $value);

        return filter_var($url, FILTER_VALIDATE_URL) === false ? null : $url;
    }

    /**
     * @param list<mixed> $values
     * @return list<int>
     */
    public static function ids(array $values): array
    {
        $ids = [];
        foreach ($values as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id !== false) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids, SORT_NUMERIC));
    }

    public static function sourceVersion(mixed $dateModified, mixed $fallback): string
    {
        $raw = trim((string) $dateModified);
        if ($raw !== '') {
            $timestamp = strtotime($raw);
            if ($timestamp !== false) {
                return gmdate('YmdHis', $timestamp);
            }
        }

        return preg_replace('/[^A-Za-z0-9._-]/', '', (string) $fallback) ?: '1';
    }
}
