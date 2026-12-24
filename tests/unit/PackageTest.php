<?php

namespace urgesta\mapfield\tests\unit;

use PHPUnit\Framework\TestCase;

/** Checks the files the Craft Plugin Store reads. */
class PackageTest extends TestCase
{
    private function root(): string
    {
        return dirname(__DIR__, 2);
    }

    public function testComposerJsonFitsThePluginStore(): void
    {
        $c = json_decode(file_get_contents($this->root() . '/composer.json'), true);
        $this->assertSame('craft-plugin', $c['type']);
        $this->assertSame('proprietary', $c['license'], 'The Craft License is "proprietary" in composer.json');
        $this->assertArrayNotHasKey('version', $c, 'The version comes from the git tag');
        $this->assertArrayHasKey('craftcms/cms', $c['require']);
        $this->assertSame('urgesta-map-field', $c['extra']['handle']);
        $this->assertArrayHasKey('changelogUrl', $c['extra']);
    }

    public function testLicenseIsTheCraftLicense(): void
    {
        $l = file_get_contents($this->root() . '/LICENSE.md');
        $this->assertStringStartsWith('# The Craft License', $l);
        $this->assertStringContainsString('Copyright © Urgesta AS', $l);
        $this->assertStringNotContainsString('YOUR_NAME_HERE', $l);
    }

    public function testChangelogHeadingsUseCraftsFormat(): void
    {
        preg_match_all('/^## (.+)$/m', file_get_contents($this->root() . '/CHANGELOG.md'), $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $h) {
            $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+(\.\d+)? - (\d{4}-\d{2}-\d{2}|Unreleased)$/', $h);
        }
    }

    public function testBuyerTextHasNoEmDashOrEmailAddress(): void
    {
        foreach (['README.md', 'CHANGELOG.md'] as $f) {
            $t = file_get_contents($this->root() . '/' . $f);
            $this->assertStringNotContainsString("\u{2014}", $t, $f);
            $this->assertDoesNotMatchRegularExpression('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', $t, $f);
        }
    }

    public function testIconIsASquareSvg(): void
    {
        $svg = simplexml_load_file($this->root() . '/src/icon.svg');
        $this->assertNotFalse($svg);
        $box = array_map('floatval', preg_split('/\s+/', trim((string)$svg['viewBox'])));
        $this->assertSame($box[2], $box[3]);
    }

    public function testLeafletIsVendoredWithItsLicence(): void
    {
        $d = $this->root() . '/src/web/assets/dist';
        $this->assertFileExists($d . '/leaflet.js');
        $this->assertFileExists($d . '/leaflet.css');
        $this->assertStringContainsString('BSD 2-Clause', file_get_contents($d . '/LEAFLET-LICENSE.txt'));
        $this->assertStringContainsString('1.9.4', file_get_contents($d . '/leaflet.js'));
    }

    public function testThePluginPagesNameNoSiteOrRival(): void
    {
        foreach (['README.md', 'STORE.md', 'CHANGELOG.md'] as $f) {
            $t = file_get_contents($this->root() . '/' . $f);
            $this->assertDoesNotMatchRegularExpression('/selfpublishing|powerlists|chrisbaird/i', $t, $f);
            // Store listings that do the same job (read 30-Nov-26): none is named in buyer text.
            $this->assertDoesNotMatchRegularExpression('/smart ?map|simple ?map|google|mapbox|geo ?maps|ez ?map|rumbo/i', $t, $f);
            $this->assertStringNotContainsString("\u{2014}", $t, $f);
        }
    }

    public function testNoCallToAnyServerFromThePluginCode(): void
    {
        $code = '';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root() . '/src')) as $f) {
            if ($f->isFile() && str_ends_with($f->getFilename(), '.php')) {
                $code .= file_get_contents($f->getPathname());
            }
        }
        $this->assertDoesNotMatchRegularExpression('/curl_|file_get_contents\(\s*[\'"]http|->request\(|Guzzle|createClient/', $code);
        $js = file_get_contents($this->root() . '/src/web/assets/dist/map.js');
        $this->assertDoesNotMatchRegularExpression('/fetch\(|XMLHttpRequest|sendBeacon/', $js);
    }

    public function testHiddenFallbackLinkShowsWhenFocused(): void
    {
        $css = file_get_contents($this->root() . '/src/web/assets/dist/map.css');
        $this->assertMatchesRegularExpression('/\.urgesta-map\.is-drawn \.urgesta-map__fallback:focus-within\s*\{[^}]*clip:\s*auto/', $css);
    }

    public function testPluginScriptAndStylesShip(): void
    {
        $d = $this->root() . '/src/web/assets/dist';
        foreach (['map.js', 'map.css', 'images/marker-icon.png', 'images/marker-shadow.png'] as $f) {
            $this->assertFileExists($d . '/' . $f);
        }
        // The repository's .gitignore ignores dist/ folders (Astro builds); the plugin's own must be let through.
        $out = [];
        exec('git -C ' . escapeshellarg($this->root()) . ' check-ignore -q src/web/assets/dist/map.js 2>&1', $out, $rc);
        $this->assertNotSame(0, $rc, 'src/web/assets/dist/map.js is ignored by git, so it would not ship');
    }
}
