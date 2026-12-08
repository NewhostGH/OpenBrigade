# Géolocalisation

Les cartes des activités et des membres, les cartes d'activité et la carte tactique (SITAC) partagent les sources
de cartes ci-dessous. Les positions viennent des adresses (géocodage) ou des positions partagées par les membres.

## Sources de cartes

Administration ▸ Options ▸ Localisation ▸ **Fonds de carte** (droit 14), table
`ob_map_source`, pré-remplie depuis `defaults` dans `config/maps.php`.

| Type               | Utilisé par                                   | Formats                                         |
| ------------------ | --------------------------------------------- | ----------------------------------------------- |
| Plan               | toutes les cartes (cartes Leaflet : sources raster uniquement) | style vectoriel JSON, tuiles raster |
| Satellite          | carte tactique : Satellite, Relief            | tuiles raster                                   |
| Relief (altitudes) | carte tactique : Relief                       | tuiles terrain-RGB (`terrarium` / `mapbox`)     |
| Bâtiments 3D       | carte tactique : Relief                       | tuiles vectorielles ou TileJSON + couche + champ de hauteur |

- Pour chaque type, la liste est ordonnée : la première source activée dont la **Zone couverte** contient le
  centre de la carte est utilisée (zone vide = monde entier) ; une source en échec (8 erreurs de tuile, 401 / 403, ou
  un style illisible) passe la main à la suivante. Déplacer la carte vers une autre zone change de source.
- Par défaut : Plan IGN → OpenFreeMap → OpenStreetMap ; orthophotos IGN → Sentinel-2 (EOX) ; terrain
  AWS ; bâtiments IGN → bâtiments OpenFreeMap. Les sources IGN couvrent la France métropolitaine et les
  DROM sous forme de rectangles (une bande des pays voisins comprise).
- **Mettre en cache** (activé par défaut) : le navigateur charge la source via
  `/maps/proxy/{id}/…`. Le serveur récupère une seule fois chaque tuile, style, police et icône, la conserve dans
  `storage/app/private/maps/{id}/` (fichiers sur disque, pas Redis), la sert ensuite à tout le monde,
  et réécrit les URL à l'intérieur des documents de style / TileJSON. Seuls les hôtes nommés par la source ou ses
  documents peuvent être récupérés. Les tuiles restent 30 jours (`cache_days`), une tuile absente un jour ; quand
  la source en amont échoue, la copie périmée est servie. Désactivé : le navigateur appelle directement le serveur
  et son hôte rejoint la CSP.
- **Pré-chargement** : autorise `php artisan ob:maps:prefetch WEST SOUTH EAST NORTH --min=10 --max=17
  [--type=satellite]` à télécharger une zone avant une opération (50 000 tuiles au plus,
  `prefetch_limit`). Désactivé par défaut pour OpenStreetMap, dont la politique d'utilisation des tuiles interdit les téléchargements en masse.
- **Vider le cache** supprime toutes les tuiles en cache ; modifier l'adresse d'une source ou la supprimer vide
  son propre cache.
- Un clic sur la carte tactique demande au serveur l'objet OpenStreetMap situé à cet endroit
  (`GET /maps/lookup`, Nominatim inverse, conservé un jour).
- Chaque tuile en cours de chargement occupe un worker PHP-FPM : l'image règle `PHP_FPM_MAX_CHILDREN=20`
  (`docker/php-fpm-pool.conf`, environ 40–60 Mo par worker occupé). Une zone froide se charge en quelques
  secondes, une zone en cache immédiatement.

| Paramètre                             | Défaut            | Effet                                           |
| ------------------------------------- | ----------------- | ----------------------------------------------- |
| `default_base` (`config/maps.php`)    | `plan`            | Fond affiché en premier sur la carte tactique   |
| `cache_days` (`config/maps.php`)      | 30                | Jours pendant lesquels une tuile en cache reste valide |
| `timeout` (`config/maps.php`)         | 15                | Secondes d'attente d'un serveur de tuiles       |
| `prefetch_limit` (`config/maps.php`)  | 50000             | Nombre maximal de tuiles téléchargées par un `ob:maps:prefetch` |
| `lookup_url` (`config/maps.php`)      | Nominatim inverse | Recherche OpenStreetMap au clic ; vide = désactivée |
| `PHP_FPM_MAX_CHILDREN` (image Docker) | 20                | Workers PHP-FPM                                 |

## Géocodage

| Paramètre (Administration ▸ Options ▸ Localisation)     | Défaut  | Effet                                                                                 |
| ------------------------------------------------------- | ------- | ------------------------------------------------------------------------------------- |
| Géocodage des adresses                                  | désactivé | Envoie le texte des adresses des activités, sections et membres à OpenStreetMap Nominatim |
| Géocodage : adresse de contact                          | vide    | E-mail transmis à Nominatim, comme l'exige sa politique d'utilisation                 |
| Géocodage : pays                                        | vide    | Codes pays à deux lettres (`fr,be`) pour restreindre la recherche                     |

- Une fois activé, l'enregistrement d'une activité, d'une section ou d'un membre met une recherche en file d'attente (tâche `GeocodeAddress`, une
  requête par seconde). Une adresse inchangée n'est pas recherchée à nouveau.
- Données existantes : `php artisan ob:geo:geocode` (`--type=E|S|P`, `--from=Y-m-d` pour les activités,
  `--force` pour tout refaire). Il attend une seconde entre deux requêtes : comptez environ une heure pour 3 000
  adresses.
- Les positions sont stockées dans `geolocalisation` (TYPE E activité, S section, P domicile du membre).

## Cartes

| Écran                                                | Qui                                                                                                 |
| ---------------------------------------------------- | --------------------------------------------------------------------------------------------------- |
| Opérations ▸ Carte des activités (`/operations/map`) | droit 41 : activités qui chevauchent une période (sélecteur de période, aujourd'hui par défaut), par section et par type |
| Membres ▸ Géolocalisation (`/personnel/map`)         | droit 76 : domicile (géocodé) ou position partagée (conservée 24 heures)                            |
| Page Activité                                        | petite carte quand l'activité a une position                                                        |

L'entrée de menu nécessite la fonctionnalité de géolocalisation (`geolocalize_enabled`).

## Localiser un membre sur demande (OwnTracks)

Un responsable demande à un membre de partager sa position pendant une plage horaire ; le téléphone du membre l'envoie
avec l'application gratuite OwnTracks (iOS, Android). Nécessite la fonctionnalité de géolocalisation et les SMS ou l'e-mail.

1. **Demander :** fiche du membre ▸ dossier Géolocalisation ▸ « Demander sa position », ou Membres ▸ Géolocalisation ▸
   « Demander une position » (membre choisi dans la fenêtre, `POST /personnel/location-requests`) ; les deux
   `?modal=add-location-request`, droit 41 dans la section du membre :
   début, fin (72 heures au plus, `config/locate.php`), motif, canal (SMS ou e-mail, d'après les
   coordonnées du membre).
2. **Premier message :** installez OwnTracks (liens des boutiques), puis ouvrez le lien de consentement (par e-mail, chaque
   lien est accompagné de son QR code, PNG intégré, `App\Mail\LocateMessage`)
   `/locate/{token}` : qui demande, pourquoi, la plage horaire ; « J’accepte » ou « Je refuse ».
3. **Second message** une fois accepté : le même lien, qui affiche désormais la configuration : un bouton « Ouvrir dans
   OwnTracks » (`owntracks:///config?inline=…`), son QR code, et les valeurs à saisir
   (mode HTTP, URL `/api/owntracks`, identifiant `ob-<id>`, mot de passe créé pour cette demande).
4. **Positions :** OwnTracks envoie en `POST /api/owntracks` (authentification basique). Dans la plage
   acceptée, une position remplace la dernière du membre (table `gps`) et s'affiche sur la carte des membres.
5. **Arrêt :** le membre se retire depuis le lien ou depuis Mon compte ▸ Position. Une fois retiré,
   refusé ou la fin passée, chaque envoi de l'application reçoit l'ordre d'arrêt
   (`setConfiguration`, suivi en veille) ; la configuration active pour cela la configuration et les commandes
   à distance.
6. **Conservation 24 heures :** `ob:positions:purge` (toutes les heures) supprime les positions de plus de 24 heures et
   fait expirer les demandes terminées.

Chaque étape (`location.requested`, `accepted`, `refused`, `withdrawn`, `stop_sent`) est écrite dans
le journal d'activité. Les demandes sont stockées dans `ob_location_request`.

| Paramètre (`config/locate.php`) | Défaut      | Effet                                |
| ----------------------------- | ----------- | ------------------------------------ |
| `max_hours`                   | 72          | Plage la plus longue qu'un responsable peut demander |
| `app_ios` / `app_android`     | pages des boutiques | Liens d'installation dans le premier message |

## Codes postaux

Les champs code postal et ville des formulaires de membre, de section et de client proposent des lieux correspondants
une fois une liste importée (rien n'est proposé avant).

- À l'installation : cochez « Importer les codes postaux » et indiquez les codes pays (FR par défaut).
- Plus tard, ou pour d'autres pays : `php artisan ob:postal-codes:import FR BE CH` (relancer remplace un
  pays). Les listes viennent de GeoNames (download.geonames.org, CC-BY 4.0).
- Stockés dans `ob_postal_code` (pays, code, lieu, région).
