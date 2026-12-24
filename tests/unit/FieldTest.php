<?php

namespace urgesta\mapfield\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\mapfield\fields\MapLocation;
use urgesta\mapfield\models\LocationData;
use urgesta\mapfield\models\Settings;

class FieldTest extends TestCase
{
    private function field(array $c = []): MapLocation
    {
        return new MapLocation($c + ['handle' => 'place']);
    }

    /** An element without its constructor, so no Craft site or generated class is needed. */
    private function el(): \craft\base\Element
    {
        return new class extends \craft\base\Element { public function __construct() { } };
    }

    public function testStoresAsOneJsonColumn(): void
    {
        $this->assertSame('json', MapLocation::dbType());
    }

    public function testFormValueBecomesLocationDataAndBackToAnArray(): void
    {
        $f = $this->field();
        $v = $f->normalizeValue(['lat' => '59,9139', 'lng' => '10.7522', 'zoom' => '11', 'address' => 'Oslo'], null);
        $this->assertInstanceOf(LocationData::class, $v);
        $this->assertSame(59.9139, $v->lat);
        $this->assertSame(['lat' => 59.9139, 'lng' => 10.7522, 'zoom' => 11, 'address' => 'Oslo'], $f->serializeValue($v, null));
        $this->assertEquals($v, $f->normalizeValue($f->serializeValue($v, null), null), 'the database value reads back the same');
        $this->assertSame('59.9139,10.7522', (string)$v);
        $this->assertSame('{"lat":59.9139,"lng":10.7522,"zoom":11,"address":"Oslo"}', json_encode($v));
    }

    public function testEmptyAndBrokenValuesAreNull(): void
    {
        $f = $this->field();
        $this->assertNull($f->normalizeValue(null, null));
        $this->assertNull($f->normalizeValue(['lat' => '', 'lng' => ''], null));
        $this->assertNull($f->normalizeValue(['lat' => '95', 'lng' => '1'], null));
        $this->assertNull($f->serializeValue(null, null));
    }

    public function testAnOutOfRangeNumberIsReportedNotDroppedSilently(): void
    {
        $f = $this->field();
        $el = $this->el();
        $f->normalizeValue(['lat' => '95', 'lng' => '1'], $el);
        $f->validateLocation($el);
        $this->assertSame(['Latitude must be between -90 and 90.'], $el->getErrors('place'));
        $el2 = $this->el();
        $f->normalizeValue(['lat' => '9', 'lng' => '1'], $el2);
        $f->validateLocation($el2);
        $this->assertFalse($el2->hasErrors());
        $el3 = $this->el();
        $f->normalizeValue(['lat' => '', 'lng' => ''], $el3);
        $f->validateLocation($el3);
        $this->assertFalse($el3->hasErrors(), 'an empty field is not an error (use Required for that)');
    }

    public function testSettingsAreChecked(): void
    {
        $this->assertTrue($this->field(['defaultLat' => 10, 'defaultLng' => 20, 'defaultZoom' => 3])->validate(['defaultLat', 'defaultLng', 'defaultZoom']));
        $bad = $this->field(['defaultLat' => 100, 'defaultLng' => 200, 'defaultZoom' => 30]);
        $bad->validate(['defaultLat', 'defaultLng', 'defaultZoom']);
        $this->assertTrue($bad->hasErrors('defaultLat') && $bad->hasErrors('defaultLng') && $bad->hasErrors('defaultZoom'));
        $this->assertContains('defaultLat', $this->field()->settingsAttributes());
        $this->assertContains('showAddress', $this->field()->settingsAttributes());
    }

    public function testEmptyCheckAndIndexColumn(): void
    {
        $f = $this->field(); $el = $this->el();
        $v = LocationData::fromArray(['lat' => 1, 'lng' => 2, 'address' => 'A & B']);
        $this->assertTrue($f->isValueEmpty(null, $el));
        $this->assertFalse($f->isValueEmpty($v, $el));
        $this->assertSame('1, 2 (A &amp; B)', $f->getPreviewHtml($v, $el));
        $this->assertSame('', $f->getPreviewHtml(null, $el));
    }

    public function testGraphQlTypes(): void
    {
        $f = $this->field();
        $this->assertSame('MapLocation', $f->getContentGqlType()->name);
        $this->assertSame('MapLocationInput', $f->getContentGqlMutationArgumentType()->name);
        $this->assertSame(['lat', 'lng', 'zoom', 'address'], array_keys($f->getContentGqlType()->getFields()));
    }

    public function testPluginSettingsRefuseABadTileAddress(): void
    {
        $s = new Settings(['tileUrl' => 'http://x.example/{z}/{x}/{y}.png']);
        $this->assertFalse($s->validate());
        $this->assertTrue($s->hasErrors('tileUrl'));
        $this->assertTrue((new Settings(['tileUrl' => 'https://t.example/{z}/{x}/{y}.png', 'maxZoom' => 18]))->validate());
        $this->assertTrue((new Settings())->validate(), 'the defaults are valid');
        $this->assertFalse((new Settings(['maxZoom' => 40]))->validate());
        $blank = new Settings(['attribution' => '  ']);
        $this->assertFalse($blank->validate(), 'a blank credit line is refused');
        $this->assertTrue($blank->hasErrors('attribution'));
    }
}
