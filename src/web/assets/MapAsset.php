<?php

namespace urgesta\mapfield\web\assets;

use craft\web\AssetBundle;

/** Leaflet 1.9.4 (BSD 2-Clause, licence kept in dist/) and this plugin's small map script. */
class MapAsset extends AssetBundle
{
    public function init(): void
    {
        $this->sourcePath = __DIR__ . '/dist';
        $this->js = ['leaflet.js', 'map.js'];
        $this->css = ['leaflet.css', 'map.css'];
        parent::init();
    }
}
