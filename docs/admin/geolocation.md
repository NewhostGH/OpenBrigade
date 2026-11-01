# Geolocation

Maps of activities and members (#60) use OpenStreetMap tiles. Positions come from addresses
(geocoding) or from positions shared by members.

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
