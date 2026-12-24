<?php

namespace urgesta\mapfield\services;

/**
 * Plain functions for a saved location: reading what a form or a database sends, keeping numbers in range,
 * and printing the map tag. No Craft classes, so the unit tests run without a site.
 */
class Location
{
    public const DEFAULT_TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    public const DEFAULT_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

    /** A number from a typed value (a comma as decimal mark is accepted), or null. */
    public static function number(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return is_finite((float)$v) ? (float)$v : null;
        }
        if (!is_string($v)) {
            return null;
        }
        $v = trim(str_replace(',', '.', $v));
        if ($v === '' || !preg_match('/^[+-]?(\d+(\.\d*)?|\.\d+)$/', $v)) {
            return null;
        }
        return (float)$v;
    }

    /**
     * Turns anything a form, a JSON column or a GraphQL mutation gives into one clean array, or null for "no pin".
     * A pin needs both a latitude in -90..90 and a longitude in -180..180. Zoom is a whole number 0..22 (default 12).
     * Returns ['lat' => float, 'lng' => float, 'zoom' => int, 'address' => string].
     */
    public static function normalize(mixed $value): ?array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : null;
        }
        if (!is_array($value)) {
            return null;
        }
        $lat = self::number($value['lat'] ?? null);
        $lng = self::number($value['lng'] ?? null);
        if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }
        $zoom = self::number($value['zoom'] ?? null);
        $zoom = $zoom === null ? 12 : (int)max(0, min(22, round($zoom)));
        $address = $value['address'] ?? '';
        $address = is_scalar($address) ? trim(preg_replace('/\s+/u', ' ', (string)$address)) : '';
        if (mb_strlen($address) > 255) {
            $address = mb_substr($address, 0, 255);
        }
        return [
            'lat' => round($lat, 6),
            'lng' => round($lng, 6),
            'zoom' => $zoom,
            'address' => $address,
        ];
    }

    /** True if something was typed into the field but is not a usable pin (so the editor gets an error, not a silent drop). */
    public static function isBroken(mixed $raw): bool
    {
        if (!is_array($raw)) {
            return false;
        }
        $typed = ($raw['lat'] ?? '') !== '' || ($raw['lng'] ?? '') !== '';
        return $typed && self::normalize($raw) === null;
    }

    /** Whether the typed latitude and longitude are numbers in range, with a plain message if not. */
    public static function problem(mixed $raw): ?string
    {
        if (!is_array($raw)) {
            return null;
        }
        $latRaw = $raw['lat'] ?? ''; $lngRaw = $raw['lng'] ?? '';
        if ($latRaw === '' && $lngRaw === '') {
            return null;
        }
        $lat = self::number($latRaw); $lng = self::number($lngRaw);
        if ($lat === null || $lng === null) {
            return 'Latitude and longitude must both be numbers.';
        }
        if ($lat < -90 || $lat > 90) {
            return 'Latitude must be between -90 and 90.';
        }
        if ($lng < -180 || $lng > 180) {
            return 'Longitude must be between -180 and 180.';
        }
        return null;
    }

    /** Keeps a tile address that is safe to put in a page: an https address with {z}, {x} and {y} (also {s} and {r}). */
    public static function cleanTileUrl(?string $url): string
    {
        $url = trim((string)$url);
        if ($url === '') {
            return self::DEFAULT_TILE_URL;
        }
        if (!preg_match('~^https://[^\s"\'<>]+$~i', $url) || !str_contains($url, '{z}') || !str_contains($url, '{x}') || !str_contains($url, '{y}')) {
            return self::DEFAULT_TILE_URL;
        }
        return $url;
    }

    /**
     * The credit line to show on the map. A blank credit line with OpenStreetMap's own tiles falls back to the
     * credit OpenStreetMap's tile rules ask for, so a map drawn from those tiles always credits them.
     */
    public static function credit(?string $tileUrl, ?string $attribution): string
    {
        $attribution = trim((string)$attribution);
        if ($attribution !== '') {
            return $attribution;
        }
        $host = strtolower((string)parse_url(self::cleanTileUrl($tileUrl), PHP_URL_HOST));
        return ($host === 'openstreetmap.org' || str_ends_with($host, '.openstreetmap.org')) ? self::DEFAULT_ATTRIBUTION : '';
    }

    /** The map tag for templates. The page script (published with the plugin) draws the map from the data attributes. */
    public static function mapHtml(array $loc, string $tileUrl, string $attribution, array $options = []): string
    {
        $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $zoom = isset($options['zoom']) ? (int)max(0, min(22, (int)$options['zoom'])) : $loc['zoom'];
        $height = $options['height'] ?? '320px';
        if (!preg_match('/^\d{1,4}(px|rem|em|vh|%)$/', (string)$height)) {
            $height = '320px';
        }
        $label = $options['label'] ?? ($loc['address'] !== '' ? 'Map showing ' . $loc['address'] : 'Map showing a location');
        $class = trim('urgesta-map ' . preg_replace('/[^A-Za-z0-9_\- ]/', '', (string)($options['class'] ?? '')));
        $link = self::osmUrl((float)$loc['lat'], (float)$loc['lng'], $zoom);
        $fallback = $e((string)$label) . '. Latitude ' . $e((string)$loc['lat']) . ', longitude ' . $e((string)$loc['lng'])
            . '. <a href="' . $e($link) . '" rel="noopener">Open this place on openstreetmap.org</a>';
        return '<div class="' . $e($class) . '" role="group" aria-label="' . $e((string)$label) . '" style="height:' . $e($height) . '"'
            . ' data-lat="' . $e((string)$loc['lat']) . '" data-lng="' . $e((string)$loc['lng']) . '" data-zoom="' . $zoom . '"'
            . ' data-tiles="' . $e(self::cleanTileUrl($tileUrl)) . '" data-attribution="' . $e(self::credit($tileUrl, $attribution)) . '">'
            . '<p class="urgesta-map__fallback">' . $fallback . '</p></div>';
    }

    /** A plain link to the place on openstreetmap.org (a normal page link, no script, no tiles loaded by your page). */
    public static function osmUrl(float $lat, float $lng, int $zoom = 12): string
    {
        $zoom = max(0, min(19, $zoom));
        $lat = rtrim(rtrim(number_format($lat, 6, '.', ''), '0'), '.');
        $lng = rtrim(rtrim(number_format($lng, 6, '.', ''), '0'), '.');
        return 'https://www.openstreetmap.org/?mlat=' . $lat . '&mlon=' . $lng . '#map=' . $zoom . '/' . $lat . '/' . $lng;
    }

    /**
     * Straight-line (great-circle) distance between two points, by the haversine formula.
     * $unit: 'km' (default), 'mi' or 'm'. Returns a float, or null for an unknown unit.
     */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2, string $unit = 'km'): ?float
    {
        $factor = ['km' => 1.0, 'mi' => 0.621371192237334, 'm' => 1000.0][strtolower($unit)] ?? null;
        if ($factor === null) {
            return null;
        }
        $r = 6371.0088;
        $p1 = deg2rad($lat1); $p2 = deg2rad($lat2);
        $a = sin(($p2 - $p1) / 2) ** 2 + cos($p1) * cos($p2) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
        return 2 * $r * asin(min(1.0, sqrt($a))) * $factor;
    }
}
