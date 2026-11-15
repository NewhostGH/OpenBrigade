# Geolocation

Maps of activities and members (#60), activity maps and the tactical map share the map sources
below. Positions come from addresses (geocoding) or from positions shared by members.

## Map sources

Administration ▸ Configuration ▸ Localisation ▸ **Fonds de carte** (permission 14), table
`ob_map_source`, seeded from `config/maps.php` `defaults`.

| Type | Used by | Formats |
| --- | --- | --- |
| Plan | every map (Leaflet maps: raster sources only) | vector style JSON, raster tiles |
| Satellite | tactical map: Satellite, Relief | raster tiles |
| Relief (altitudes) | tactical map: Relief | terrain-RGB tiles (`terrarium` / `mapbox`) |
| Bâtiments 3D | tactical map: Relief | vector tiles or TileJSON + layer + height field |

- Per type the list is ordered: the first enabled source whose **Zone couverte** holds the
  map's centre is used (empty zone = worldwide); a source failing (8 tile errors, 401 / 403, or
  an unreadable style) hands over to the next one. Moving the map to another zone switches source.
- Defaults: Plan IGN → OpenFreeMap → OpenStreetMap; IGN orthophotos → Sentinel-2 (EOX); AWS
  terrain; IGN buildings → OpenFreeMap buildings. IGN sources cover metropolitan France and the
  DROM as rectangles (a strip of the neighbouring countries included).
- **Mettre en cache** (default on): the browser loads the source through
  `/maps/proxy/{id}/…`. The server fetches each tile, style, font and icon once, keeps it in
  `storage/app/private/maps/{id}/` (files on disk, not Redis), serves it to everyone after that,
  and rewrites the URLs inside style / TileJSON documents. Only hosts named by the source or its
  documents can be fetched. Tiles stay `MAP_CACHE_DAYS` days (30), a missing tile one day; when
  the upstream fails, the stale copy is served. Off: the browser calls the server directly and
  its host joins the CSP.
- **Pré-chargement**: allows `php artisan maps:prefetch WEST SOUTH EAST NORTH --min=10 --max=17
  [--type=satellite]` to download an area before an operation (at most `MAP_PREFETCH_LIMIT`
  tiles, 50 000). Off by default for OpenStreetMap, whose tile policy forbids bulk downloads.
- **Vider le cache** deletes every cached tile; editing a source's address or deleting it clears
  its own cache.
- A click on the tactical map asks the server for the OpenStreetMap object there
  (`GET /maps/lookup`, Nominatim reverse, kept a day).
- Each tile in flight takes a PHP-FPM worker: the image sets `PHP_FPM_MAX_CHILDREN=20`
  (`docker/php-fpm-pool.conf`, about 40-60 MB per busy worker). A cold area loads in a few
  seconds, a cached one at once.

| Env | Default | Effect |
| --- | --- | --- |
| `MAP_DEFAULT_BASE` | `plan` | Base shown first on the tactical map |
| `MAP_CACHE_DAYS` | 30 | Days a cached tile stays fresh |
| `MAP_TIMEOUT` | 15 | Seconds to wait for a tile server |
| `MAP_PREFETCH_LIMIT` | 50000 | Most tiles one `maps:prefetch` run downloads |
| `MAP_LOOKUP_URL` | Nominatim reverse | OpenStreetMap lookup on click; empty = off |
| `PHP_FPM_MAX_CHILDREN` | 20 | PHP-FPM workers (Docker image) |

## Geocoding

| Setting (Administration ▸ Configuration ▸ Localisation) | Default | Effect |
| --- | --- | --- |
| Géocodage des adresses | off | Sends the address text of activities, sections and members to OpenStreetMap Nominatim |
| Géocodage : adresse de contact | empty | E-mail passed to Nominatim, as its usage policy asks |
| Géocodage : pays | empty | Two-letter country codes (`fr,be`) to restrict the search |

- Once on, saving an activity, a section or a member queues a lookup (`GeocodeAddress` job, one
  request per second). An unchanged address is not looked up again.
- Existing data: `php artisan geo:geocode` (`--type=E|S|P`, `--from=Y-m-d` for activities,
  `--force` to redo all). It waits one second between requests: count about an hour per 3 000
  addresses.
- Positions are stored in `geolocalisation` (TYPE E activity, S section, P member home).

## Maps

| Screen | Who |
| --- | --- |
| Personnel ▸ Géolocalisation ▸ Activités en cours | permissions 76 and 41: activities in progress on a date, by section and type |
| Personnel ▸ Géolocalisation ▸ Membres | permission 76: home (geocoded) or last shared position |
| Activité page | small map when the activity has a position |

The menu entry needs the geolocation feature (`geolocalize_enabled`).

## Postal codes

The postcode and city fields of the member, section and client forms suggest matching places once
a list is imported (nothing is suggested before).

- At setup: tick "Importer les codes postaux" and give the country codes (default FR).
- Later, or for more countries: `php artisan postal-codes:import FR BE CH` (re-running replaces a
  country). The lists come from GeoNames (download.geonames.org, CC-BY 4.0).
- Stored in `ob_postal_code` (country, code, place, region).
