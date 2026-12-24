<?php

namespace urgesta\mapfield;

use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterComponentTypesEvent;
use craft\services\Fields;
use urgesta\mapfield\fields\MapLocation;
use urgesta\mapfield\models\Settings;
use yii\base\Event;

/**
 * Map Field: a location field with a map in the control panel.
 * Version 1 makes no call of its own to any server. Map pictures load in the browser from the tile address in the settings.
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';
    public bool $hasCpSettings = true;

    public function init(): void
    {
        parent::init();
        Event::on(Fields::class, Fields::EVENT_REGISTER_FIELD_TYPES, static function (RegisterComponentTypesEvent $event) {
            $event->types[] = MapLocation::class;
        });
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return \Craft::$app->getView()->renderTemplate('urgesta-map-field/settings', ['settings' => $this->getSettings()]);
    }
}
