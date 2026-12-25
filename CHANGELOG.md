# Release Notes for Map Field, for Craft

## 1.0.1 - 2026-12-25

### Changed
- Store keywords: map field, location field, pin, openstreetmap and coordinates added. No change to how the plugin works.

## 1.0.0 - 2026-12-25

### Added
- Initial release.
- The Map Location field: click or drag a pin, or type latitude and longitude. Keeps latitude, longitude, zoom and an optional typed address.
- Keyboard use in the control panel: arrow keys move the pin, plus and minus zoom, Enter and Delete place and clear it.
- `entry.field.map()` template tag with a text fallback (label, numbers, link to openstreetmap.org) for visitors without scripts and screen readers.
- `entry.field.link()` for a plain openstreetmap.org link and `entry.field.distanceTo(other, 'km'|'mi'|'m')` for the straight-line distance.
- GraphQL type and input type, element index column.
- Plugin settings for the tile address and credit line (default OpenStreetMap standard tiles with the credit its tile rules ask for). The credit line cannot be left blank.
- Leaflet 1.9.4 included. No call of its own to any server.
