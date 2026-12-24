<?php

namespace urgesta\mapfield\models;

use craft\base\Model;
use craft\helpers\Template;
use JsonSerializable;
use Stringable;
use urgesta\mapfield\Plugin;
use urgesta\mapfield\services\Location;

/**
 * What a template gets from the field: `entry.place.lat`, `.lng`, `.zoom`, `.address`, and `{{ entry.place.map() }}`.
 */
class LocationData implements JsonSerializable, Stringable
{
    public function __construct(
        public readonly float $lat,
        public readonly float $lng,
        public readonly int $zoom,
        public readonly string $address = '',
    ) {
    }

    public static function fromArray(?array $a): ?self
    {
        $n = Location::normalize($a);
        return $n ? new self($n['lat'], $n['lng'], $n['zoom'], $n['address']) : null;
    }

    public function toArray(): array
    {
        return ['lat' => $this->lat, 'lng' => $this->lng, 'zoom' => $this->zoom, 'address' => $this->address];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /** "lat,lng" */
    public function __toString(): string
    {
        return $this->lat . ',' . $this->lng;
    }

    /**
     * The map tag. Options: zoom (0..22), height ("320px"), class, label (text for screen readers).
     * Loads the map script once per page. The visitor's browser fetches the pictures from the tile address in the plugin settings.
     */
    public function map(array $options = []): \Twig\Markup
    {
        $plugin = Plugin::getInstance();
        $s = $plugin->getSettings();
        \Craft::$app->getView()->registerAssetBundle(\urgesta\mapfield\web\assets\MapAsset::class);
        return Template::raw(Location::mapHtml($this->toArray(), $s->tileUrl, $s->attribution, $options));
    }

    /** A plain link to this place on openstreetmap.org. Needs no script and loads nothing on your page. */
    public function link(?int $zoom = null): string
    {
        return Location::osmUrl($this->lat, $this->lng, $zoom ?? $this->zoom);
    }

    /**
     * Straight-line distance to another Map Location value (or a plain array with lat and lng).
     * $unit is 'km' (default), 'mi' or 'm'. Returns null if the other place is empty or the unit is unknown.
     * The result is a float: use the Twig |round filter to show it.
     */
    public function distanceTo(mixed $other, string $unit = 'km'): ?float
    {
        if ($other instanceof self) {
            $o = $other->toArray();
        } else {
            $o = Location::normalize($other);
        }
        if (!$o) {
            return null;
        }
        return Location::distance($this->lat, $this->lng, $o['lat'], $o['lng'], $unit);
    }
}
