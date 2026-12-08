# Extensions

Administration ▸ Plugins (droit 14) est une place de marché de type KASM : le catalogue
fusionne tous les **dépôts** activés, et les extensions s'installent en un clic.

## Modèle de sécurité : à lire d'abord

**Une extension s'exécute avec les mêmes privilèges que l'application elle-même.** Il n'y a pas
de bac à sable. Mesures d'atténuation :

- L'installation et chaque action du cycle de vie exigent le droit 14.
- Le SHA-256 du dépôt est **obligatoire** et vérifié avant l'extraction ;
  une archive corrompue ou altérée est refusée.
- Les archives sont contrôlées contre le parcours de chemins (`..`, chemins absolus, lettres de
  lecteur) et les bombes d'archive (zip ≤ 20 Mo, ≤ 500 entrées, ≤ 50 Mo
  décompressés).
- Le manifeste doit correspondre au slug du catalogue et prendre en charge la version de
  l'application en cours (`min_app_version`).
- Une extension qui plante au démarrage est ignorée, journalisée et listée sur la page
  Plugins (elle ne peut pas mettre l'application à terre).

N'ajoutez que des dépôts de confiance : **un dépôt compromis signifie une exécution de code
à distance**. Le dépôt officiel est livré activé et ne peut pas être supprimé.

Chaque dépôt propose deux dérogations, **activées par défaut**, signalées par un badge rouge
lorsqu'elles sont désactivées (chaque désactivation est confirmée et auditée) :

- **Vérification SSL** : à désactiver uniquement derrière un proxy d'entreprise qui intercepte le trafic ou
  pour un dépôt de développement avec un certificat auto-signé.
- **Vérification SHA-256** : à désactiver uniquement pour un dépôt que vous contrôlez et dont le
  catalogue ne publie pas de sommes de contrôle ; les archives s'installent alors sans vérification.

## Dépôts

Un dépôt est une URL qui sert un fichier `registry.json` :

```json
{
  "name": "Dépôt officiel OpenBrigade",
  "plugins": [
    {
      "slug": "animaux",
      "name": "Animaux",
      "version": "1.0.0",
      "description": "Gestion des chiens de recherche et autres animaux.",
      "download_url": "https://github.com/NewhostGH/openbrigade-plugins/releases/download/animaux-1.0.0/animaux.zip",
      "sha256": "…",
      "min_app_version": "6.0.0",
      "max_app_version": "6.999",
      "author": "OpenBrigade",
      "category": "Opérationnel",
      "icon": "https://…/animaux-icon.png",
      "screenshots": ["https://…/animaux-1.png", "https://…/animaux-2.png"],
      "homepage": "https://github.com/NewhostGH/openbrigade-plugins"
    }
  ]
}
```

`author`, `category`, `icon`, `screenshots` (≤ 8) et `homepage` sont des champs de
présentation facultatifs (filtre par catégorie, recherche, cartes à icône, fiche détaillée).
Les valeurs d'icône, de capture d'écran et de page d'accueil doivent être des URL http(s) ; toute autre valeur
est ignorée.

### Fenêtre de compatibilité et branches parallèles

Chaque entrée déclare `min_app_version` (obligatoire) et `max_app_version`
(facultatif, inclusif). **Sans plafond, une extension se déclare compatible avec toutes les
futures versions d'OpenBrigade** : publiez-en un (par exemple `6.999`) dès que vous
savez qu'une version majeure vous casse.

Le **même slug peut apparaître plusieurs fois** dans un dépôt (une entrée par
branche), si bien qu'un auteur peut maintenir en parallèle une ligne 6.x et une ligne 7.x :

```json
{ "slug": "animaux", "version": "1.8.2", "min_app_version": "6.0.0", "max_app_version": "6.999", … }
{ "slug": "animaux", "version": "2.1.0", "min_app_version": "7.0.0", … }
```

Chaque installation voit, pour chaque slug, la **meilleure version compatible avec sa propre
version de l'application** (les mises à jour ne sont proposées que dans une branche compatible) ; si aucune branche
ne convient, l'extension affiche « Incompatible » avec la plage requise. Le processus
d'installation revérifie la fenêtre d'après le `plugin.json` livré ; les extensions
dont la fenêtre ne contient plus la version en cours après une mise à jour de l'application sont
signalées par un badge sur la page.

Les catalogues de tous les dépôts activés sont fusionnés (le premier dépôt qui publie un
slug possède toutes ses branches) et mis en cache une heure par dépôt (« Actualiser »
force le rafraîchissement) ; un dépôt défaillant ne dégrade que lui-même. Hébergez le vôtre en
dupliquant le dépôt officiel et en ajoutant l'URL brute de son `registry.json` depuis
le panneau « Dépôts ».

## Paquets d'extension

Un paquet est un zip contenant, à sa racine (ou dans un unique dossier de premier
niveau, la structure des archives de version GitHub) :

```dir
plugin.json
src/…                    ← PSR-4 code (declared in "autoload")
database/migrations/…    ← optional, run on enable
```

`plugin.json` :

```json
{
  "name": "Animaux",
  "slug": "animaux",
  "version": "1.0.0",
  "description": "…",
  "min_app_version": "6.0.0",
  "provider": "ObPlugin\\Animaux\\AnimauxServiceProvider",
  "authors": ["OpenBrigade"],
  "autoload": { "ObPlugin\\Animaux\\": "src" }
}
```

Le `provider` est un fournisseur de services Laravel standard (routes, vues,
migrations, traductions, entrées de navigation). Les extensions installées se trouvent dans
`plugins/<slug>` (ignoré par git).

## Tables de base de données

Une extension peut créer ses propres tables : livrez des migrations Laravel standard dans
`database/migrations/`, elles s'exécutent automatiquement lorsque l'extension est
**activée** (`migrate --path=…`, consignées dans la table `migrations` de l'application).
La désactivation n'annule jamais les migrations : les données survivent à un cycle
désactivation/activation ; une désinstallation propre doit être documentée (ou livrer une commande artisan pour cela).

## Conventions de nommage

Tout ce qu'une extension crée dans des espaces de noms partagés porte trois marqueurs :
**`ob`**, **`plugin`** et le **nom de l'extension**, afin que ses éléments n'entrent pas en collision
avec l'application, entre eux, ni ne soient pris pour du code du cœur :

| Élément | Convention | Exemple (slug `animaux`) |
| --- | --- | --- |
| Espace de noms / classes PHP | `ObPlugin\<StudlyName>\…` | `ObPlugin\Animaux\AnimauxServiceProvider` |
| Tables de base de données | `ob_plugin_<slug>_<table>` | `ob_plugin_animaux_dossier` |
| Fichiers de migration | `…_ob_plugin_<slug>_<change>.php` | `2026_08_01_000000_create_ob_plugin_animaux_tables.php` |
| Noms de routes | `ob-plugin.<slug>.…` | `ob-plugin.animaux.index` |
| Préfixe d'URL | `/plugins/<slug>/…` | `/plugins/animaux` |
| Espaces de noms de vues et de traductions | `ob-plugin-<slug>::…` | `view('ob-plugin-animaux::index')` |
| Clés de configuration | `ob-plugin-<slug>.…` | `config('ob-plugin-animaux.enabled')` |
| Clés de cache / tâches / commandes | `ob:plugin:<slug>:…` | `php artisan ob:plugin:animaux:sync` |

Le processus du dépôt ne les impose pas (encore) : elles constituent le critère de revue
du dépôt officiel et l'attente pour les dépôts tiers.

## Cycle de vie

| Action                    | Effet                                                                  |
| ------------------------- | ---------------------------------------------------------------------- |
| Installer / Mettre à jour | téléchargement → vérification → extraction → validation → `plugins/<slug>` |
| Activer                   | exécute les migrations de l'extension, puis la démarre à chaque requête |
| Désactiver                | cesse de la démarrer (**les migrations ne sont pas annulées**, aucune perte de données) |
| Désinstaller              | supprime les fichiers et l'enregistrement (extensions désactivées uniquement) |

Une **mise à jour** apparaît lorsqu'un dépôt publie une `version` plus élevée (les catalogues
restent en cache 1 h ; « Actualiser » force le rafraîchissement). Elle remplace d'un bloc le dossier de l'extension,
conserve l'état activé et exécute immédiatement ses **nouvelles** migrations
lorsqu'elle est activée : la nouvelle version est donc en service dès la requête suivante.

Pour écrire votre propre extension, voir [docs/dev/plugins.md](../dev/plugins.md).
