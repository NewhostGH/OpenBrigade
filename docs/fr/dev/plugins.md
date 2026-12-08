# Développer des extensions OpenBrigade

Comment créer, tester et publier une extension pour le catalogue Administration ▸ Plugins.
Pour le point de vue administrateur (dépôts, modèle de sécurité, cycle de vie), voir
[docs/admin/plugins.md](../admin/plugins.md).

## Ce qu'est une extension

Une extension est un zip extrait dans `plugins/<slug>/`, décrit par un manifeste `plugin.json`
et démarré par un **service provider Laravel standard**. Il n'y a pas de couche d'API
dédiée : le provider d'une extension activée est enregistré comme n'importe quel provider de
l'application, avec les mêmes privilèges.

```dir
hello-world/
├── plugin.json
├── src/
│   └── HelloWorldServiceProvider.php   ← + any other PSR-4 classes
├── routes/web.php                      ← optional, loaded by YOUR provider
├── resources/views/…                   ← optional, loaded by YOUR provider
├── lang/fr/…                           ← optional, loaded by YOUR provider
└── database/migrations/…               ← optional, run by the app on enable
```

### plugin.json

```json
{
  "name": "Hello World",
  "slug": "hello-world",
  "version": "1.0.0",
  "description": "Minimal example plugin.",
  "min_app_version": "6.0.0",
  "max_app_version": "6.999",
  "provider": "ObPlugin\\HelloWorld\\HelloWorldServiceProvider",
  "authors": ["You"],
  "autoload": { "ObPlugin\\HelloWorld\\": "src" }
}
```

- `slug` : `^[a-z0-9][a-z0-9-]{1,49}$`, identique au slug de l'entrée du dépôt et au nom du
  dossier d'installation.
- `min_app_version` / `max_app_version` : fenêtre de compatibilité, bornes incluses,
  comparée (`version_compare`) à la version installée (ligne 1 de la configuration) ;
  l'installation est refusée en dehors. `max_app_version` est facultative mais **fortement
  recommandée** (par exemple `6.999` pour une extension limitée à la série 6.x) : sans elle,
  votre extension se déclare compatible avec toutes les futures versions majeures d'OpenBrigade.
- `provider` : FQCN résolu grâce à `autoload`, une table préfixe PSR-4 → dossier relative à la
  racine de l'extension (ni `..`, ni chemin absolu).
- Utilisez l'espace de noms conventionnel (`ObPlugin\<Name>\…`) pour éviter les collisions
  avec l'application (`App\…`) et les autres extensions.

### Maintenir plusieurs lignes de l'application en parallèle

Publiez **une entrée de dépôt par ligne, avec le même slug** : par exemple, maintenez
`1.x (min 6.0.0, max 6.999)` pour les installations 6.x pendant que vous livrez
`2.x (min 7.0.0)` pour la 7.x. Chaque installation ne voit, et ne reçoit les mises à jour que
de la ligne compatible avec sa propre version de l'application.

## Le service provider

Un simple `Illuminate\Support\ServiceProvider`. Tout ce que peut faire le provider d'un
package Laravel fonctionne ici :

```php
namespace ObPlugin\HelloWorld;

use Illuminate\Support\ServiceProvider;

class HelloWorldServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = base_path('plugins/hello-world');

        $this->loadRoutesFrom($base.'/routes/web.php');
        $this->loadViewsFrom($base.'/resources/views', 'hello-world');
        $this->loadTranslationsFrom($base.'/lang', 'hello-world');

        // Sidebar entry: NavigationService reads config('navigation.top')
        // at request time, so pushing into it from boot() just works.
        $groups = config('navigation.top', []);
        // Same permission and feature as the route's middleware.
        $groups[1]['items'][] = [
            'key' => 'hello-world.index', 'label' => 'hello-world::nav.index',
            'route' => 'hello-world.index', 'icon' => 'hand',
        ];
        config(['navigation.top' => $groups]);
    }
}
```

Une entrée du menu latéral prend soit une `route` (à privilégier), soit une simple `url`
(allumée sur ce chemin et en dessous).

Les vues sont référencées avec leur espace de noms (`view('hello-world::index')`), les
traductions aussi (`__('hello-world::messages.title')`).

### Ce que vous pouvez (et devez) réutiliser de l'application

- **Routes** : enveloppez-les dans `Route::middleware(['web', 'auth'])` et protégez-les avec
  les mêmes middlewares de route que le cœur : `permission:<id>` (identifiants de droits
  hérités) et `feature:<key>` (drapeaux ob_feature).
- **Modèles / base de données** : Eloquent et le query builder sur le schéma de l'application,
  ou vos propres tables (livrez des migrations : préfixez-les par `obp_<slug>_…`).
- **Services** via le conteneur : `PermissionResolver`, `SectionScopeService` (isolation des
  données !), `FeatureService`, `NotificationService` (e-mail/SMS), `GeneralSettingService`,
  `App\Support\Audit` pour la piste d'activité, `App\Support\Money`, …
- **Interface** : étendez `layout.app`, utilisez les composants Blade `x-ob-*` et les classes
  CSS `ob-*` pour que les pages de l'extension s'intègrent naturellement.

### Contraintes

- **Aucune dépendance composer** : l'autoloader fonctionne sans composer (le `vendor/` de
  l'application et vos sources PSR-4 uniquement). Intégrez les sources d'une bibliothèque
  nécessaire (si sa licence le permet) dans votre arborescence PSR-4, ou proposez-la au cœur.
- Les conventions Blade s'appliquent aux vues livrées (i18n via `__()`, pas de `<style>` en
  ligne) ; `php artisan ob:views:lint` ne contrôle pas les vues des extensions, mais du Blade
  compilé cassé se manifeste par un échec de chargement.
- Un provider qui lève une exception au démarrage ne casse pas l'application : l'extension est
  ignorée, journalisée et signalée sur la page Plugins jusqu'à correction.
- Une exception levée à l'exécution par le code d'une extension (route, contrôleur, vue) ne
  produit jamais d'erreur 500 : l'utilisateur obtient une page 424 « Ce module a rencontré une erreur » dans
  l'enveloppe de l'application, et l'erreur est journalisée. Les composants du cœur qui ont été
  supprimés (par exemple `x-ob-toolbar`, devenu `x-ob-pagebar`) cassent toujours la page de
  l'extension : gardez vos vues sur les composants listés dans `docs/dev/conventions.md`.

## Versions et mises à jour

Le catalogue compare la `version` de **l'entrée du dépôt** avec la ligne installée
(`version_compare`) : une version plus récente au catalogue fait apparaître un badge et un
bouton « Mettre à jour ». Une mise à jour est une réinstallation du nouveau zip :

1. téléchargement et vérification SHA-256 (selon les options du dépôt) ;
2. le dossier de l'extension est **remplacé en bloc** : ne stockez jamais d'état dans
   `plugins/<slug>/`, utilisez la base de données ou `storage/` ;
3. l'état activé est conservé et, si l'extension était activée, ses **nouvelles migrations
   s'exécutent immédiatement** (la table des migrations de Laravel les suit, donc seuls les
   nouveaux fichiers s'exécutent) ;
4. le nouveau code démarre à la requête suivante.

Les migrations ne sont jamais annulées, ni à la désactivation *ni* à la mise à jour : écrivez-les
donc de façon additive et tolérante à la répétition. Incrémentez `version` à chaque
modification publiée ; le catalogue est mis en cache 1 h (« Actualiser » force un
rafraîchissement).

## Boucle de développement locale

1. Travaillez directement dans `plugins/<slug>/` (ignoré par git dans le dépôt de l'application :
   gardez l'extension dans son propre dépôt) et activez-la une fois ; les changements de code
   s'appliquent immédiatement, car le provider est réenregistré à chaque requête.
2. Pour tester le **pipeline**, construisez le zip et servez un dépôt local :

   ```bash
   cd my-plugin && zip -r ../hello-world-1.0.0.zip . && cd ..
   sha256sum hello-world-1.0.0.zip     # → registry.json "sha256"
   ```

   Servez `registry.json` et le zip (GitHub raw convient, tout hébergeur statique aussi),
   puis ajoutez-le dans le panneau « Dépôts ». Pour un dépôt de développement sans vrais
   certificats ni sommes de contrôle, désactivez les options SSL / SHA-256 du dépôt.
3. Le dépôt d'exemple
   ([openbrigade-plugin-registry-example](https://github.com/NewhostGH/openbrigade-plugin-registry-example))
   est la structure de référence à dupliquer pour publier.

## Liste de contrôle de publication

- [ ] `slug` identique dans `plugin.json`, `registry.json` et l'arborescence du zip
- [ ] `version` incrémentée (semver), `min_app_version` exacte
- [ ] `sha256` = empreinte des octets exacts du zip envoyé
- [ ] Métadonnées de catalogue facultatives : `category`, `icon`, `screenshots` (≤ 8),
      `homepage`, `author` : URL https uniquement
- [ ] Migrations additives ; aucun état conservé sous `plugins/<slug>/`
- [ ] Testé : installation → activation → utilisation → mise à jour → désactivation → désinstallation
