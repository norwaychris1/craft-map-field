# Map Field, for Craft

A map location field for Craft 5. The editor clicks the map or drags a pin, or types a latitude and longitude. The field keeps the position, the zoom and an optional typed address. Templates get the numbers and a small map tag.

## What it does
- One field type, **Map Location**, stored as one JSON value.
- Control panel input: click the map to place the pin, drag it to move it, or type latitude and longitude in the boxes (a comma works as the decimal mark). A zoom box and a "Clear pin" button sit beside them.
- Keyboard: Tab to the map, arrow keys move the pin (Shift for ten times the step), plus and minus zoom, Enter puts a pin in the middle, Delete clears it.
- A typed latitude outside -90 to 90, or longitude outside -180 to 180, stops the save with a plain message. Nothing is dropped silently.
- Field settings: the view a new entry starts from (latitude, longitude, zoom) and whether to show the typed address box.
- The element index shows "lat, lng (address)".
- GraphQL: a `MapLocation` object type (`lat`, `lng`, `zoom`, `address`) and a matching input type for mutations.

## In a template
```twig
{% if entry.place %}
  {{ entry.place.lat }}, {{ entry.place.lng }}, zoom {{ entry.place.zoom }}
  {{ entry.place.address }}
  {{ entry.place.map({ height: '320px', zoom: 12, class: 'my-map', label: 'Map of our office' }) }}
{% endif %}
```
`entry.place` is empty when there is no pin. `{{ entry.place }}` prints `lat,lng`. The `map()` options are all optional: `zoom` (0 to 22), `height` (a number with px, rem, em, vh or %), `class` and `label` (read out by screen readers).

## Helpers for templates
```twig
{# A plain link to the place on openstreetmap.org. Needs no script. #}
<a href="{{ entry.place.link }}">Open in OpenStreetMap</a>
<a href="{{ entry.place.link(16) }}">Zoomed in</a>

{# Straight-line distance to another Map Location value: 'km' (default), 'mi' or 'm'. #}
{{ entry.place.distanceTo(other.place)|round(1) }} km
{{ entry.place.distanceTo(other.place, 'mi')|round(1) }} miles
```
`distanceTo()` returns `null` when the other place is empty or the unit is not km, mi or m, so test it with `{% if d is not null %}`. It is the straight line over the earth (haversine), not a road distance.

The `map()` tag is built to be read without the map: inside it sits a text line with the label, the latitude and longitude, and a link to openstreetmap.org. Visitors without scripts see that line. When the map is drawn, the line stays in the page for screen readers and is no longer shown. The tag has `role="group"` and an `aria-label` (your `label` option).

## Map pictures and the tile address
The plugin makes **no call of its own to any server**, and has no geocoding in version 1. The map pictures (tiles) are fetched by the browser of the person looking at the map, from the tile address in the plugin settings. The default is the standard OpenStreetMap server, with the credit line its tile rules ask for. That server is meant for light use. A busy site should set its own tile provider in the settings and follow that provider's rules. The address must start with `https://` and contain `{z}`, `{x}` and `{y}`. The credit line is yours to change when you change provider, and it cannot be left blank.

Leaflet 1.9.4 (BSD 2-Clause licence, kept in `src/web/assets/dist/LEAFLET-LICENSE.txt`) draws the map. It is published with the plugin, not loaded from anywhere else.

## What it does not do
- No address search: the typed address is only text kept next to the pin. It does not move the pin.
- One pin per field. No routes, areas or clusters.
- The map tag loads Leaflet on the page where you use it. If you want a different map library on your site, read the numbers and draw your own.

## Install
Add the package with Composer and install it from Settings, Plugins, as for any Craft plugin. Free in development. Needs Craft 5.

## Data
The value is stored in your own database, in the field's own column. The plugin keeps nothing else and sends no data anywhere. The tile server does see each map viewer's IP address when their browser fetches the pictures, as with any embedded map, so name your tile provider in your privacy notice.
