# API d'import / export

Webservices JSON protégés par jeton, pour synchroniser les membres et les activités avec un
système externe (base de données d'une fédération, site de formation). Successeur des scripts
`api/` d'eBrigade : mêmes charges utiles, mêmes codes `errnum`.

Code : `routes/api.php`, `App\Http\Controllers\Api\V1\ImportExportController`,
`App\Services\Api\*`, `App\Http\Middleware\RequireApiToken`. Tests :
`tests/Feature/ApiV1Test.php`.

## Points d'accès

| Méthode + chemin | Alias hérité | Jeton | Fonction |
| --- | --- | --- | --- |
| `POST /api/v1/personnel/search` | `POST /api/export/search.php` | export | Recherche des membres, avec leurs compétences valides |
| `POST /api/v1/personnel/import` | `POST /api/import/people.php` | import | Crée ou met à jour un membre |
| `POST /api/v1/events/import` | `POST /api/import/event.php` | import | Crée ou met à jour une activité |

Les alias hérités existent pour que les clients écrits pour eBrigade continuent de fonctionner
après la mise à jour. Les nouveaux clients utilisent `/api/v1`. Toutes les routes : 60 appels
par minute et par IP.

## Activation et jetons

À définir dans **Administration ▸ Options** (lignes `configuration` héritées) :

| Paramètre | Ligne | Effet |
| --- | --- | --- |
| `webservice_key` | 50 | Jeton d'export. Vide = API d'export désactivée (`errnum` 10, 503). |
| `import_api` | 64 | Interrupteur d'import. Désactivé = API d'import désactivée (`errnum` 10, 503). |
| `import_api_token` | 66 | Jeton d'import. Vide = API d'import désactivée. |

Envoyez le jeton dans `Authorization: Bearer <token>` (à privilégier) ou dans un champ `token`
du corps JSON (ancien format). Utilisez une valeur aléatoire longue, par exemple
`openssl rand -hex 32`. Un mauvais jeton est consigné dans le canal `security`.

## Requêtes et réponses

- Corps : JSON brut (lu quel que soit le `Content-Type`, comme le faisait eBrigade). Les noms
  de champs sont ceux de l'ancien système.
- La recherche répond une liste JSON. Les imports répondent
  `{"status":"success","errnum":0,"message":"…","id":<P_ID or E_CODE>}`
  avec **201** à la création et **200** à la mise à jour.
- Chaque refus répond `{"status":"error","errnum":<code>,"message":"…"}`.

| `errnum` | HTTP | Signification |
| --- | --- | --- |
| 10 | 503 | API non activée |
| 20 | 400 | Le corps n'est pas un objet JSON non vide |
| 30 | 401 | Jeton absent |
| 40 | 403 | Mauvais jeton |
| 50 | 422 | Recherche sans aucun critère (nouveau dans OpenBrigade) |
| 1050-1320 | 422 | Champ invalide ou manquant, mêmes codes qu'eBrigade |
| 1400-1430 (activités) | 422 | Dates de session invalides ou dans le désordre |
| 1450 | 422 | Type d'activité inconnu |
| 1400 (membres), 1460 | 409 | Membre / activité en double |
| 1432 | 409 | Mise à jour : `P_ID` ne correspond pas à `P_NOM` |
| 1431, 1470 | 404 | Cible de la mise à jour introuvable |

Le code exact de chaque champ se trouve dans le service qui le contrôle
(`PersonnelImportService`, `EventImportService`).

### `personnel/search`

Critères (combinés par ET, correspondance de préfixe insensible à la casse, exacte avec
`"qstrict":1`) : `id`, `username`, `lastname`, `firstname`, `email`, `phone` (correspond à
`P_PHONE` ou `P_PHONE2`). `"exclude_old":1` écarte les anciens membres. Les personnes externes
(`P_STATUT = EXT`) ne sont jamais renvoyées. Chaque résultat : `id`, `username`,
`lastname`, `firstname`, `email`, `birthdate`, `phone`, `phone2`, `sexe`,
`section`, `skills` (`{PS_ID: TYPE}` des compétences non expirées).

### `personnel/import`

`action` : `ImportPersonnel` (création) ou `UpdatePersonnel` (mise à jour de `P_ID` ; son
`P_NOM` doit correspondre). Obligatoires : `P_CODE`, `P_STATUT`, `P_NOM`, `P_PRENOM`,
`P_BIRTHDATE`, `P_SEXE`, `P_CIVILITE`, `P_DATE_ENGAGEMENT`, `P_SECTION`.
Facultatifs : les autres champs d'identité et de contact `pompier` de l'exemple hérité,
`P_GRADE` (`-` par défaut), `P_PAYS` (65 par défaut), `P_MDP` (empreinte md5 ; omis =
pas de mot de passe à la création, inchangé à la mise à jour), et `competences`
(`[{"id":2,"expiration":"2030-12-31"}]`), qui **remplace** toutes les compétences du membre
lorsqu'il n'est pas vide. Les dates sont au format `Y-m-d`. Les nouveaux membres sont créés
masqués (`P_HIDE = 1`) ; les membres externes (`EXT`) ne reçoivent aucun groupe d'accès.

### `events/import`

`event_code` `0` crée, toute autre valeur réécrit cette activité. Obligatoires :
`event_name`, `event_type` (`TE_CODE`), `location`, `address`, `section`,
`event_sessions` (`[{"session_id":1,"start":"2026-11-17 10:15","end":"…"}]`,
identifiants de 1 à n, chronologiques, `Y-m-d H:i`). Facultatifs : `competence` (une
compétence de formation), `type_formation` (`I`/`R`), `stagiaires`, `contact_entreprise`,
`contact_tel`, `telephone`, `comment`, `tarif`, `url`, et `people`
(`[{"user_id":560,"function_id":5}]`), chacun inscrit à chaque session.

## Venir d'eBrigade

Les points d'accès `api/` d'eBrigade et leurs équivalents OpenBrigade :

| Fichier hérité | Consommateur | Statut |
| --- | --- | --- |
| `api/export/search.php` | Systèmes externes (jeton d'export) | `personnel/search` |
| `api/import/people.php` | Systèmes externes (jeton d'import) | `personnel/import` |
| `api/import/event.php` | Systèmes externes (jeton d'import) | `events/import` |
| `api/export/test/search_people.php`, `api/import/test/*.php` | Pages de démonstration d'administration (droit 14) appelant les points d'accès ci-dessus | Non repris : utilisez `curl` |
| `api/index.php`, `*/index.php` | Protections de dossiers vides | Inutile |

Non repris : les clés SOAP par section d'eBrigade (`section.WEBSERVICE_KEY`, conservées dans
la base mais inutilisées), ses rapports « Accès Webservice » et le client de récupération de
fédération (`import_api.php`).

### Notes de parité

Mêmes champs de requête, mêmes codes `errnum` et mêmes messages, même sortie de recherche.
Différences qu'un client peut remarquer :

- `errnum` est un nombre JSON (`30`) ; eBrigade envoyait une chaîne (`"30"`).
- Les refus portent un vrai statut HTTP ; eBrigade répondait toujours 200.
- Les imports réussis ajoutent l'`id` créé ou mis à jour.
- Une recherche sans critère renvoie `errnum` 50 au lieu d'une erreur SQL.
- `UpdatePersonnel` agit sur tout membre dont le `P_NOM` correspond ; eBrigade exigeait aussi
  `ID_API = P_ID`, que son propre `ImportPersonnel` ne renseignait jamais, si bien que les
  membres créés par l'API ne pouvaient pas être mis à jour.
- Un nouveau membre sans `P_MDP` n'a pas de mot de passe (comme avec le formulaire de création
  natif) au lieu d'en recevoir un aléatoire.

## Exemple

```bash
curl -X POST https://openbrigade.example.org/api/v1/personnel/search \
  -H "Authorization: Bearer $OB_EXPORT_TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"lastname":"dupont","exclude_old":1}'
```
