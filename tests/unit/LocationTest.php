<?php

namespace urgesta\mapfield\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\mapfield\services\Location;

class LocationTest extends TestCase
{
    public function testNumbersAcceptACommaAndRefuseJunk(): void
    {
        $this->assertSame(59.9, Location::number('59,9'));
        $this->assertSame(-3.0, Location::number(' -3 '));
        $this->assertSame(0.5, Location::number('.5'));
        $this->assertNull(Location::number('12abc'));
        $this->assertNull(Location::number(''));
        $this->assertNull(Location::number(null));
        $this->assertNull(Location::number(NAN));
        $this->assertNull(Location::number('1e5'));
    }

    public function testNormalizeKeepsAGoodPin(): void
    {
        $this->assertSame(
            ['lat' => 59.9139, 'lng' => 10.7522, 'zoom' => 11, 'address' => 'Karl Johans gate 1'],
            Location::normalize(['lat' => '59,9139', 'lng' => '10.7522', 'zoom' => '11', 'address' => "  Karl Johans   gate 1 "])
        );
    }

    public function testNormalizeAcceptsJsonText(): void
    {
        $this->assertSame(['lat' => 1.0, 'lng' => 2.0, 'zoom' => 12, 'address' => ''], Location::normalize('{"lat":1,"lng":2}'));
    }

    public function testNoPinWhenEmptyOrOutOfRange(): void
    {
        $this->assertNull(Location::normalize(null));
        $this->assertNull(Location::normalize(''));
        $this->assertNull(Location::normalize(['lat' => '', 'lng' => '']));
        $this->assertNull(Location::normalize(['lat' => 91, 'lng' => 0]));
        $this->assertNull(Location::normalize(['lat' => -90.5, 'lng' => 0]));
        $this->assertNull(Location::normalize(['lat' => 0, 'lng' => 181]));
        $this->assertNull(Location::normalize(['lat' => 5]));
        $this->assertNotNull(Location::normalize(['lat' => 90, 'lng' => -180]));
    }

    public function testZoomIsAWholeNumberFrom0To22(): void
    {
        $this->assertSame(22, Location::normalize(['lat' => 1, 'lng' => 1, 'zoom' => 99])['zoom']);
        $this->assertSame(0, Location::normalize(['lat' => 1, 'lng' => 1, 'zoom' => -4])['zoom']);
        $this->assertSame(7, Location::normalize(['lat' => 1, 'lng' => 1, 'zoom' => '6.6'])['zoom']);
        $this->assertSame(12, Location::normalize(['lat' => 1, 'lng' => 1, 'zoom' => 'x'])['zoom']);
    }

    public function testAddressIsTrimmedAndCapped(): void
    {
        $a = Location::normalize(['lat' => 1, 'lng' => 1, 'address' => str_repeat('å', 300)])['address'];
        $this->assertSame(255, mb_strlen($a));
        $this->assertSame('', Location::normalize(['lat' => 1, 'lng' => 1, 'address' => ['x']])['address']);
    }

    public function testProblemsGetPlainMessages(): void
    {
        $this->assertNull(Location::problem(['lat' => '', 'lng' => '']));
        $this->assertNull(Location::problem(['lat' => '10', 'lng' => '20']));
        $this->assertSame('Latitude and longitude must both be numbers.', Location::problem(['lat' => '10', 'lng' => '']));
        $this->assertSame('Latitude and longitude must both be numbers.', Location::problem(['lat' => 'x', 'lng' => '1']));
        $this->assertSame('Latitude must be between -90 and 90.', Location::problem(['lat' => '95', 'lng' => '1']));
        $this->assertSame('Longitude must be between -180 and 180.', Location::problem(['lat' => '9', 'lng' => '181']));
    }

    public function testTileUrlMustBeHttpsWithThePlaceholders(): void
    {
        $this->assertSame(Location::DEFAULT_TILE_URL, Location::cleanTileUrl(''));
        $this->assertSame(Location::DEFAULT_TILE_URL, Location::cleanTileUrl('http://a.example/{z}/{x}/{y}.png'));
        $this->assertSame(Location::DEFAULT_TILE_URL, Location::cleanTileUrl('https://a.example/tiles.png'));
        $this->assertSame(Location::DEFAULT_TILE_URL, Location::cleanTileUrl('https://a.example/{z}/{x}/{y}.png"><script>'));
        $this->assertSame('https://t.example/{z}/{x}/{y}@2x.png', Location::cleanTileUrl('https://t.example/{z}/{x}/{y}@2x.png'));
    }

    public function testMapTagIsEscapedAndCarriesTheData(): void
    {
        $loc = ['lat' => 59.9, 'lng' => 10.7, 'zoom' => 11, 'address' => '"><b>x</b>'];
        $html = Location::mapHtml($loc, Location::DEFAULT_TILE_URL, Location::DEFAULT_ATTRIBUTION, ['zoom' => 30, 'height' => 'evil;', 'class' => 'a"b c', 'label' => '<i>']);
        $this->assertStringContainsString('data-lat="59.9" data-lng="10.7" data-zoom="22"', $html);
        $this->assertStringContainsString('style="height:320px"', $html);
        $this->assertStringContainsString('role="group"', $html);
        $this->assertStringNotContainsString('<i>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('class="urgesta-map ab c"', $html);
        $this->assertStringContainsString('data-tiles="https://tile.openstreetmap.org/{z}/{x}/{y}.png"', $html);
        $this->assertStringContainsString('OpenStreetMap', $html);
    }

    public function testOpenStreetMapTilesAlwaysCarryTheirCredit(): void
    {
        $osm = Location::DEFAULT_TILE_URL;
        $this->assertSame(Location::DEFAULT_ATTRIBUTION, Location::credit($osm, ''));
        $this->assertSame(Location::DEFAULT_ATTRIBUTION, Location::credit($osm, '   '));
        $this->assertSame(Location::DEFAULT_ATTRIBUTION, Location::credit('https://a.tile.openstreetmap.org/{z}/{x}/{y}.png', ''));
        $this->assertSame('Tiles by Example', Location::credit('https://t.example/{z}/{x}/{y}.png', 'Tiles by Example'));
        $this->assertSame('', Location::credit('https://t.example/{z}/{x}/{y}.png', ''));
        $this->assertSame('', Location::credit('https://notopenstreetmap.org.example/{z}/{x}/{y}.png', ''));
        $html = Location::mapHtml(['lat' => 1.0, 'lng' => 2.0, 'zoom' => 5, 'address' => ''], $osm, '');
        $this->assertStringContainsString('OpenStreetMap&lt;/a&gt; contributors', $html);
    }

    public function testDefaultMapLabelUsesTheAddress(): void
    {
        $html = Location::mapHtml(['lat' => 1.0, 'lng' => 2.0, 'zoom' => 5, 'address' => 'Oslo'], Location::DEFAULT_TILE_URL, '');
        $this->assertStringContainsString('aria-label="Map showing Oslo"', $html);
    }

    public function testMapTagHasATextFallbackWithALink(): void
    {
        $html = Location::mapHtml(['lat' => 59.9139, 'lng' => 10.7522, 'zoom' => 11, 'address' => 'Oslo <b>'], Location::DEFAULT_TILE_URL, '');
        $this->assertStringContainsString('<p class="urgesta-map__fallback">', $html);
        $this->assertStringContainsString('Latitude 59.9139, longitude 10.7522', $html);
        $this->assertStringContainsString('href="https://www.openstreetmap.org/?mlat=59.9139&amp;mlon=10.7522#map=11/59.9139/10.7522"', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }

    public function testOsmLinkIsPlainAndClamped(): void
    {
        $this->assertSame('https://www.openstreetmap.org/?mlat=59.9139&mlon=10.7522#map=12/59.9139/10.7522', Location::osmUrl(59.9139, 10.7522));
        $this->assertSame('https://www.openstreetmap.org/?mlat=-3&mlon=0#map=19/-3/0', Location::osmUrl(-3.0, 0.0, 40));
    }

    public function testDistanceInKmMilesAndMetres(): void
    {
        // Oslo to Bergen is about 305 km in a straight line.
        $km = Location::distance(59.9139, 10.7522, 60.3913, 5.3221);
        $this->assertEqualsWithDelta(305, $km, 4);
        $this->assertEqualsWithDelta($km * 0.621371, Location::distance(59.9139, 10.7522, 60.3913, 5.3221, 'mi'), 0.01);
        $this->assertEqualsWithDelta($km * 1000, Location::distance(59.9139, 10.7522, 60.3913, 5.3221, 'M'), 1);
        $this->assertSame(0.0, Location::distance(1, 2, 1, 2));
        $this->assertNull(Location::distance(1, 2, 3, 4, 'furlongs'));
        // Across the date line the short way round.
        $this->assertEqualsWithDelta(111.2, Location::distance(0, 179.5, 0, -179.5), 1);
        // Pole to pole is half the circumference, about 20,015 km.
        $this->assertEqualsWithDelta(20015, Location::distance(-90, 0, 90, 0), 5);
    }

    public function testLocationDataLinkAndDistance(): void
    {
        $a = \urgesta\mapfield\models\LocationData::fromArray(['lat' => 59.9139, 'lng' => 10.7522, 'zoom' => 9]);
        $b = \urgesta\mapfield\models\LocationData::fromArray(['lat' => 60.3913, 'lng' => 5.3221]);
        $this->assertStringContainsString('#map=9/59.9139/10.7522', $a->link());
        $this->assertStringContainsString('#map=15/', $a->link(15));
        $this->assertEqualsWithDelta(305, $a->distanceTo($b), 4);
        $this->assertEqualsWithDelta(189.5, $a->distanceTo($b, 'mi'), 3);
        $this->assertEqualsWithDelta(305, $a->distanceTo(['lat' => '60,3913', 'lng' => 5.3221]), 4);
        $this->assertNull($a->distanceTo(null));
        $this->assertNull($a->distanceTo(['lat' => 99, 'lng' => 0]));
        $this->assertNull($a->distanceTo($b, 'x'));
    }
}
