// Run (needs the scratch Craft site from the done file, served on 127.0.0.1:8099, and Playwright):
//   node tests/e2e/cp.mjs <entryId> <entryTitleSlug>
// Optional: CP_SECTION (section handle, default spots), CP_USER and CP_PASSWORD (default admin and Passw0rd-test1), CP_WIDTH (default 1280).
// Opens the entry in the control panel, checks the pin input, keyboard use, typed numbers and saving. Blocks every outside request.
import { createRequire } from 'node:module';
const { chromium } = createRequire(import.meta.url)('playwright');
const [id, slug] = process.argv.slice(2);
const base = 'http://127.0.0.1:8099';
let fails = 0; const ok = (c, m) => { console.log((c ? 'PASS ' : 'FAIL ') + m); if (!c) fails++; };
const b = await chromium.launch(); const ctx = await b.newContext({ viewport: { width: parseInt(process.env.CP_WIDTH || '1280', 10), height: 1000 } });
const outside = [];
await ctx.route('**/*', r => { const u = r.request().url(); if (u.startsWith(base)) return r.continue(); outside.push(u); return r.abort(); });
const p = await ctx.newPage(); const errs = []; p.on('pageerror', e => errs.push(String(e)));
await p.goto(base + '/admin/login'); await p.fill('input[name=username]', process.env.CP_USER || 'admin'); await p.fill('input[name=password]', process.env.CP_PASSWORD || 'Passw0rd-test1'); await p.click('button[type=submit]');
await p.waitForURL(/admin\/dashboard/);
await p.goto(`${base}/admin/entries/${process.env.CP_SECTION || 'spots'}/${id}-${slug}`);
await p.waitForSelector('.urgesta-mapinput__map .leaflet-container, .urgesta-mapinput__map.leaflet-container');
// Start from a known pin, so the test can be run again
await p.fill('[data-part=lat]', '59.9139'); await p.fill('[data-part=lng]', '10.7522'); await p.fill('[data-part=zoom]', '11'); await p.press('[data-part=zoom]', 'Tab');
await p.keyboard.press('Control+s'); await p.waitForTimeout(2500); await p.reload(); await p.waitForSelector('.urgesta-mapinput__map.leaflet-container');
ok(await p.inputValue('[data-part=lat]') === '59.9139' && await p.inputValue('[data-part=lng]') === '10.7522', 'saved pin shows in the number boxes');
ok(await p.locator('.urgesta-mapinput').first().locator('.leaflet-marker-icon').count() === 1, 'one pin is on the map');
const startLat = await p.inputValue('[data-part=lat]');
await p.focus('.urgesta-mapinput__map'); await p.keyboard.press('ArrowUp');
ok(parseFloat(await p.inputValue('[data-part=lat]')) > parseFloat(startLat), 'Arrow Up moves the pin north');
const l2 = parseFloat(await p.inputValue('[data-part=lat]'));
await p.keyboard.press('Shift+ArrowUp');
ok(parseFloat(await p.inputValue('[data-part=lat]')) - l2 > 5 * (l2 - parseFloat(startLat)), 'Shift makes the step bigger');
await p.keyboard.press('ArrowRight'); ok(parseFloat(await p.inputValue('[data-part=lng]')) > 10.7522, 'Arrow Right moves the pin east');
await p.keyboard.press('+'); await p.waitForTimeout(800); ok(parseInt(await p.inputValue('[data-part=zoom]')) === 12, 'Plus zooms in');
await p.fill('[data-part=lat]', '60,5'); await p.fill('[data-part=lng]', '11'); await p.press('[data-part=lng]', 'Tab');
const mk = await p.evaluate(() => { const r = document.querySelector('.urgesta-mapinput'); return r.__marker().getLatLng(); });
ok(Math.abs(mk.lat - 60.5) < 1e-6 && mk.lng === 11, 'typed numbers (with a comma) move the pin');
await p.fill('[data-part=lat]', '95'); await p.press('[data-part=lat]', 'Tab');
ok(await p.locator('.urgesta-mapinput.has-error').count() === 1 && await p.getAttribute('[data-part=lat]', 'aria-invalid') === 'true', 'a latitude over 90 is marked as an error');
await p.fill('[data-part=lat]', '60.5'); await p.press('[data-part=lat]', 'Tab');
await p.fill('[data-part=address]', 'Typed address'); 
await p.click('.urgesta-mapinput__map', { position: { x: 100, y: 100 } });
const clicked = await p.inputValue('[data-part=lat]'); ok(clicked !== '60.5', 'a click on the map places the pin: ' + clicked);
await p.keyboard.press('Control+s'); await p.waitForTimeout(2500);
await p.reload(); await p.waitForSelector('.urgesta-mapinput__map.leaflet-container');
ok(await p.inputValue('[data-part=lat]') === clicked && await p.inputValue('[data-part=address]') === 'Typed address', 'saved and reloaded: the pin and address are kept');
await p.focus('.urgesta-mapinput__map'); await p.keyboard.press('Delete');
ok(await p.inputValue('[data-part=lat]') === '' && await p.locator('.urgesta-mapinput').first().locator('.leaflet-marker-icon').count() === 0, 'Delete clears the pin');
await p.screenshot({ path: process.env.SHOT || '/tmp/cp-map.png' });
ok(errs.length === 0, 'no script error: ' + errs.join(' | '));
ok(outside.filter(u => !/craftcms\.com/.test(u)).every(u => /tile\.openstreetmap\.org/.test(u)), 'apart from Craft\'s own update checks, the only outside requests are tile pictures: ' + [...new Set(outside.map(u => new URL(u).host))].join(','));
await b.close(); console.log(fails ? fails + ' FAILED' : 'ALL PASS'); process.exit(fails ? 1 : 0);
