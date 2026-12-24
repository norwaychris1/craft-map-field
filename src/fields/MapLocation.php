<?php

namespace urgesta\mapfield\fields;

use Craft;
use craft\base\ElementInterface;
use craft\base\Field;
use craft\base\PreviewableFieldInterface;
use craft\helpers\Html;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use yii\db\Schema;
use urgesta\mapfield\models\LocationData;
use urgesta\mapfield\Plugin;
use urgesta\mapfield\services\Location;
use urgesta\mapfield\web\assets\MapAsset;

/**
 * One map pin: latitude, longitude, zoom and an optional typed address, stored as one JSON value.
 */
class MapLocation extends Field implements PreviewableFieldInterface
{
    /** View for a map with no pin yet */
    public float $defaultLat = 20.0;
    public float $defaultLng = 0.0;
    public int $defaultZoom = 2;
    public bool $showAddress = true;

    public static function displayName(): string
    {
        return Craft::t('urgesta-map-field', 'Map Location');
    }

    public static function icon(): string
    {
        return 'location-dot';
    }

    public static function dbType(): string
    {
        return Schema::TYPE_JSON;
    }

    public function settingsAttributes(): array
    {
        return array_merge(parent::settingsAttributes(), ['defaultLat', 'defaultLng', 'defaultZoom', 'showAddress']);
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();
        $rules[] = [['defaultLat'], 'number', 'min' => -90, 'max' => 90];
        $rules[] = [['defaultLng'], 'number', 'min' => -180, 'max' => 180];
        $rules[] = [['defaultZoom'], 'integer', 'min' => 0, 'max' => 22];
        $rules[] = [['showAddress'], 'boolean'];
        return $rules;
    }

    public function getSettingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('urgesta-map-field/field-settings', ['field' => $this]);
    }

    /** What the database or a form gives becomes a LocationData, or null for "no pin". */
    public function normalizeValue(mixed $value, ?ElementInterface $element): mixed
    {
        if ($value instanceof LocationData || $value === null) {
            return $value;
        }
        // Something was typed or sent but is not a usable pin: remember why, so saving the entry can say so.
        $problem = is_array($value) ? Location::problem($value) : null;
        if ($problem && $element) {
            $this->problems[spl_object_id($element)] = $problem;
        } elseif ($element) {
            unset($this->problems[spl_object_id($element)]);
        }
        return LocationData::fromArray(Location::normalize($value));
    }

    /** @var array<int, string> Problem text by element object id */
    private array $problems = [];

    public function serializeValue(mixed $value, ?ElementInterface $element): mixed
    {
        return $value instanceof LocationData ? $value->toArray() : null;
    }

    public function isValueEmpty(mixed $value, ElementInterface $element): bool
    {
        return !$value instanceof LocationData;
    }

    /** A latitude or longitude that is not a number in range gives a message on save, and is never dropped silently. */
    public function getElementValidationRules(): array
    {
        return [['validateLocation', 'skipOnEmpty' => false]];
    }

    public function validateLocation(ElementInterface $element): void
    {
        $problem = $this->problems[spl_object_id($element)] ?? null;
        if ($problem) {
            $element->addError('field:' . $this->handle, $problem);
        }
    }

    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        $view = Craft::$app->getView();
        $view->registerAssetBundle(MapAsset::class);
        $settings = Plugin::getInstance()->getSettings();
        $id = Html::id($this->handle);
        $name = $this->handle;
        $has = $value instanceof LocationData;
        return Craft::$app->getView()->renderTemplate('urgesta-map-field/input', [
            'id' => $id,
            'name' => $name,
            'field' => $this,
            'value' => $has ? $value : null,
            'tileUrl' => Location::cleanTileUrl($settings->tileUrl),
            'attribution' => Location::credit($settings->tileUrl, $settings->attribution),
            'maxZoom' => $settings->maxZoom,
        ]);
    }

    /** Element index column: "lat, lng" and the address if there is one. */
    public function getPreviewHtml(mixed $value, ElementInterface $element): string
    {
        if (!$value instanceof LocationData) {
            return '';
        }
        $text = $value->lat . ', ' . $value->lng . ($value->address !== '' ? ' (' . $value->address . ')' : '');
        return Html::encode($text);
    }

    public function getContentGqlType(): Type|array
    {
        static $type = null;
        return $type ??= new ObjectType([
            'name' => 'MapLocation',
            'fields' => [
                'lat' => Type::nonNull(Type::float()),
                'lng' => Type::nonNull(Type::float()),
                'zoom' => Type::nonNull(Type::int()),
                'address' => Type::string(),
            ],
            'resolveField' => static fn($v, $args, $ctx, $info) => $v instanceof LocationData ? $v->{$info->fieldName} : null,
        ]);
    }

    public function getContentGqlMutationArgumentType(): Type|array
    {
        static $type = null;
        return $type ??= new InputObjectType([
            'name' => 'MapLocationInput',
            'fields' => [
                'lat' => Type::nonNull(Type::float()),
                'lng' => Type::nonNull(Type::float()),
                'zoom' => Type::int(),
                'address' => Type::string(),
            ],
        ]);
    }
}
