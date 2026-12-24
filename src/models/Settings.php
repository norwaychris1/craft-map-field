<?php

namespace urgesta\mapfield\models;

use craft\base\Model;
use urgesta\mapfield\services\Location;

/** Plugin settings: where the map pictures come from. The plugin itself never calls this address. */
class Settings extends Model
{
    public string $tileUrl = Location::DEFAULT_TILE_URL;
    public string $attribution = Location::DEFAULT_ATTRIBUTION;
    public int $maxZoom = 19;

    protected function defineRules(): array
    {
        return [
            [['tileUrl', 'attribution'], 'string'],
            [['tileUrl'], 'validateTileUrl'],
            [['attribution'], 'required', 'message' => 'Add a credit line. Tile providers, OpenStreetMap among them, ask for one on every map.'],
            [['maxZoom'], 'integer', 'min' => 1, 'max' => 22],
        ];
    }

    public function validateTileUrl(): void
    {
        if (trim($this->tileUrl) === '') {
            return;
        }
        if (Location::cleanTileUrl($this->tileUrl) === Location::DEFAULT_TILE_URL && trim($this->tileUrl) !== Location::DEFAULT_TILE_URL) {
            $this->addError('tileUrl', 'The tile address must start with https:// and contain {z}, {x} and {y}.');
        }
    }
}
