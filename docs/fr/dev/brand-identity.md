# Identité de marque

L'apparence et le ton d'OpenBrigade : mots, symboles, couleurs, icônes, images. La structure du code est décrite dans
[conventions.md](conventions.md). **La cohérence avant tout** : quand un cas n'est pas couvert, copiez
le pattern existant le plus courant, puis ajoutez la règle ici.

## 1. Ton

Professionnel mais chaleureux : clair, calme, respectueux. Jamais froid, jamais familier.

- Toujours **vous**, jamais « tu ».
- Phrases courtes et actives. Dites ce qui s'est passé, puis ce qu'il faut faire.
- Des impératifs directs (« Choisissez… ») plutôt que des « Veuillez… » répétés.
- Pas de reproche, pas de point d'exclamation, pas de majuscules pour insister, pas de « avec succès ».

## 2. Textes de l'interface en français

Tous les textes de l'interface vivent dans `lang/fr/*.php` (le lint i18n interdit le texte en dur dans Blade),
avec leur jumeau anglais dans `lang/en/*.php` : mêmes clés, mêmes paramètres (`tests/Lint/I18n/EnglishParityTest`).
Ajoutez un texte aux deux fichiers dans la même modification.
`lang/fr.json` ne traduit que les chaînes que les vues du framework utilisent en `@lang('…')`, comme le
pied de page de la mise en page des e-mails et le résumé de pagination (« Affichage de 1 à 48 sur 66 résultats »).

Les textes anglais (`lang/en`) suivent le §3 : orthographe américaine, casse de phrase, « you », pas
d'espace avant `: ; ? !`, guillemets “…”, le même mot pour la même chose (Activity, Duty, Skill, Dues, Staff,
Delete, Save, Edit).

- **Casse de phrase** partout : `Journal d'activité`. Les acronymes et les noms propres gardent leur casse.
- **Patterns** : succès `Événement enregistré.` · erreur `Le fichier est trop volumineux. La taille maximale est de 10 Mo.` · confirmation `Voulez-vous vraiment supprimer ce véhicule ? Cette action est irréversible.` · vide `Aucun événement pour cette période.` · chargement `Chargement…`
- **Vocabulaire** : Supprimer (pas Effacer), Enregistrer (pas Sauvegarder), Modifier (pas Éditer), Ajouter, Rechercher, Exporter, Annuler, Personnel, Section.
- **Typographie** : voir §4 (espaces, guillemets, tiret demi-cadratin, points de suspension) ; capitales accentuées (`État`).
- **Formats** : date `d/m/Y`, heure `H:i`, plage `08:00–12:00`, décimales `12,5`, montant `Money::format()` → `12,50 €`, valeur vide `__('common.empty_value')` → `-`. Le stockage reste en ISO.

## 3. Anglais (code, docs, commits)

- Orthographe américaine (`organization`, `color`), en accord avec les identifiants.
- Docs : « you », titres en casse de phrase, paragraphes courts, tableaux pour les données de référence.
- Les commentaires expliquent le *pourquoi* en une phrase courte.
- Les fichiers de doc sont en minuscules avec des tirets (`brand-identity.md`), sauf les noms
  conventionnels (`README`, `CHANGELOG`, `AGENTS`, `CLAUDE`, `CONTRIBUTING`, `TODO`, `IDEAS`).
- Nom du produit : **OpenBrigade**. Ancien système : **eBrigade**.

## 4. Symboles

Règles par langue. Lint : `tests/Lint/Text/` (français sur `lang/fr`, tiret demi-cadratin dans la prose anglaise).
Les valeurs jointes dans le code passent par `App\Support\Typography` (`join()`, `range()`, `dash()`), qui
lit les séparateurs de la langue de l'interface dans `lang/<locale>/common.php` (`typography.*`) : n'écrivez jamais
de tiret entre deux valeurs en PHP, Blade ou SQL.

| Signe | Texte de l'interface en français (`lang/fr`) | Anglais (code, docs, commits) |
|---|---|---|
| Tiret demi-cadratin `–` | Plages, sans espaces (`0–14 ans`, `08:00–12:00`) ; entre des mots, avec espaces (`Plafond – :section`) | Plages uniquement (`1–5`, `2025–2026`) |
| Tiret cadratin `—` | Non utilisé | Avec parcimonie, sans espaces |
| Trait d'union `-` | Mots composés, numéros de référence (`n° 88-1149`), valeur vide | Mots composés, valeur vide |
| Avant `: ; ? !` | Une espace (`&nbsp;` en HTML) | Pas d'espace |
| Guillemets | `« :name »`, jamais `"` | `"…"` |
| Points de suspension | `…`, jamais `...` | `...` dans le code, `…` dans la prose |
- **Barre verticale** `|` : titres de page (`Événements | OpenBrigade`).
- **Flèche** `→` : docs uniquement, pour les chemins et les correspondances.
- **Guillemets** `« »` : citer un nom dans un texte français.
- **Émojis** : jamais.

## 5. Couleurs

- Chaque couleur est un jeton dans `resources/css/variables.css`, nommé d'après son rôle. Pas d'hexadécimal brut dans
  le CSS des modules ni dans Blade (valeurs hexadécimales héritées : à déplacer quand vous touchez le fichier). Stylelint
  l'impose sur les fichiers migrés (`npm run lint-css`).
- Deux variantes du design Transition : **Transition** (clair, par défaut) et **Nuit** (sombre), définies
  sur `<html data-theme>`. Le choix de l'utilisateur (`data-theme-pref` : `transition`, `nuit` ou `auto`)
  vaut `auto` par défaut, ce qui suit l'appareil (`public/js/ob-theme.js`). Une variante ne fait que
  surcharger des jetons `--ob-*` ; les composants ne testent jamais `[data-theme]`.
- Les jetons `--ob-*` viennent de la maquette figée (`tests/e2e/reference/mockups/skeuo.css`, `--sk-*`
  dans ce fichier).
- Les classes Bootstrap portent un sens : `primary` action principale (une par vue), `secondary` neutre,
  `success` terminé/valide, `danger` destructeur/erreur, `warning` attention, `info` information neutre.
- Marque : le bleu marine (`--bs-primary`, `--ob-mod`, `--ob-primary-bg`) pour les surfaces de marque, le corail `--ob-accent` pour les états actifs
  uniquement (jamais en texte sur fond blanc, jamais pour un danger).
- La couleur ne porte jamais le sens seule ; le texte respecte le contraste WCAG AA.

## 6. Icônes

Font Awesome 7 Free, `fas` uniquement. Une icône par action : ajouter `fa-plus`, modifier `fa-pen` (pas
`fa-edit`), supprimer `fa-trash`, enregistrer `fa-save`, annuler `fa-times`, confirmer `fa-check`, voir
`fa-eye`, dupliquer `fa-copy`, retour `fa-arrow-left`, rechercher `fa-search`, actualiser `fa-sync`, Excel `fa-file-excel`,
télécharger `fa-download`, imprimer `fa-print`.

- Icône avant le texte, `me-1`, `aria-hidden="true"`.
- Les boutons à icône seule reçoivent `title` et `aria-label` (même texte français).

## 7. Images

- Images statiques dans `public/images/`. SVG pour les logos, icônes et insignes ; PNG/WebP pour les photos.
- **Logo** : un médaillon, une épée devant une fleur de lys sur une étoile à huit branches (CC BY-SA 4.0,
  crédits dans [../legal/logo.md](../legal/logo.md)). `images/logo.svg` (Transition) et
  `images/logo-dark.svg` (Nuit). Affichez-le avec `<img class="ob-logo" src="{{ asset('images/logo.svg') }}">` :
  le jeton `--ob-logo` change le fichier selon le thème. Favicon : `public/favicon.svg`
  (suit le mode sombre de l'appareil), `favicon.ico`, `apple-touch-icon.png`, référencés dans
  `layout/_theme.blade.php`.
- Les images porteuses de sens reçoivent un `alt` court en français ; les images décoratives `alt=""`. N'omettez jamais `alt`.
- Avatars via `HasAvatar::getAvatarUrl()`. Pas de lien direct vers des ressources externes ; les URL externes passent par `config/`.
- Rien de plus de 500 Ko dans le dépôt.

## 7b. Objets et mouvement (design Transition)

Les éléments à l'écran sont dessinés comme l'objet réel qu'ils remplacent ; choisissez l'objet, pas une décoration.

| Objet | Usage | Composant |
|--------|---------|-----------|
| Feuille de papier | Listes et tableaux | `<x-ob-commandbar>` + `<x-ob-table>` |
| Note adhésive | Explications, jamais les erreurs | `<x-ob-note>` |
| Tampon encreur | Un état atteint (Clôturé, Validé) | `<x-ob-stamp tone="red\|ok\|ink">` |
| Ruban washi | Événements d'un calendrier | `.ob-tape .ob-tape-{garde,formation,dps,manoeuvre}` |
| Compteur à palettes | Totaux clés | `<x-ob-flap :value :label>` dans `.ob-flapboard` (`.ob-flapboard-compact` : côte à côte, libellé dessous) |
| Cadran | Un taux (0-100) | `<x-ob-gauge :value text label>` |
| Calendrier mural | Vues mensuelles | `.ob-wallcal` + `.ob-cal-grid`, ou FullCalendar dans `.ob-wallcal` (surcharges dans `ob-calendar.css`). L'élément `data-ob-calendar` est la racine `.fc` elle-même : les variables de FullCalendar se définissent avec `[data-ob-calendar].fc` (hors couche, jetons de couleur pleine uniquement, un jeton de dégradé rend les boutons transparents). `data-compact` = mois du tableau de bord avec points d'événements |
| Tableau magnétique | Planning de garde, glisser ou toucher puis toucher | `<x-ob-board>` (`eraser`, slot `actions`) + `.ob-magnet` ; grilles de garde `ob-board.css`, déplacements `ob-board.js` → `POST /operations/duty/board/move` (un déplacement enregistré à la fois, 409 quand le tableau a changé) |
| Panneau en liège + fiches | Organigrammes | `<x-ob-cork>`, `<x-ob-index>`, `ul.ob-org` |
| Registre | Main courante, historique | `<x-ob-logbook :entries>` (entrée : heure, titre, texte, lien, tampon, auteur, important ; slot `head` pour la première ligne, slot par défaut pour le formulaire de saisie) |
| Feuillet carbone | Demande de remplacement (`replacement/create`) | `.ob-slip*` dans `ob-fiche.css` : feuille blanche sur sa copie rose, cases numérotées aux bords partagés, réponses tapées sur les lignes, choix sous forme de badges nominatifs (radio), tampon pour envoyer |
| Bordereau de demande | Déclarer une absence (`unavailability/create`) | `.ob-absence-slip` dans `ob-absences.css` : feuille de papier au bord supérieur perforé ; champs d'heures affichés seulement pour « Heures » |
| Badge d'identité | Trombinoscope (`personnel/photo-directory`) | `.ob-idbadge` dans `ob-personnel.css` : fente perforée, photo carrée, nom, section, rôle (groupe de droits) ; se soulève au survol |
| Formulaire préimprimé | Fiche d'activité (`event/form`) | `.ob-fiche*` dans `ob-fiche.css` : en-tête avec case numéro, sections numérotées en caractères dactylographiés (compteur CSS sur `.ob-form-label`), réponses tapées sur des lignes réglées, cases à cocher imprimées, enregistrement par tampon encreur, coupon de suppression sous une perforation ; papier `--ob-file-*` |
| Bureau des opérations | Activité | `<x-ob-desk>` + `<x-ob-desk-doc>` + `<x-ob-desk-pane>` : bureau en chêne (`public/images/desk/oak.svg`, `walnut.svg` la nuit : planches entières à joints décalés, étirées sur le bureau, jamais en mosaïque) qui garde sa forme (se met à l'échelle comme une seule image, bouton plein écran), objets disposés à des endroits fixes et dessinant leur vrai contenu (porte-bloc de l'effectif, carte épinglée, lignes de la main courante, télex, plaques dans un dossier, bannette), mug / radio / stylos en décor ; un clic soulève un document, Échap le repose, URL `#key`, pli conservé dans localStorage ; liste de cartes sous 1100 px ; une page affichée sur le bureau (`embed`) perd son fil d'Ariane (`html.ob-in-desk`), et le slot du panneau peut se placer au-dessus (Remplacement : liste d'attente) |
| Tiroir de classement / dossier | Documents | `<x-ob-drawer>` (`pressboard` pour le dossier, `local hash` pour des onglets dans la page avec une URL chacun ; un hash qui désigne un élément dans un panneau l'ouvre) |
| Livre de comptes | Bilan financier | `.ob-ledger` (ob-statistics.css) : couverture en toile, page réglée, colonnes euros / centimes, écritures en `--ob-font-hand`, une ligne par écriture avec sa date (l'heure quand elle est connue) et un lien vers sa fiche ; sections et types se replient avec `<details>` ; un œil masque toute ligne, type ou section (barré, exclu des totaux et des exports ; `hide[]` dans l'URL, remplacé sur place par `ob-ledger.js`) |
| Meuble de classement | Bibliothèque (bois), Rapports (acier, chemises kraft) | `<x-ob-cabinet>` + `<x-ob-cabinet-drawer>` (`steel`), chemises `.ob-rfolder`, chemise ouverte `.ob-rdossier` |
| Carte murale | Carte des activités, Géolocalisation, Cartographie | `<x-ob-wallmap :markers :label>` : épingles = points fixes, figurine = position en direct, légende |
| Carte de planification militaire | SITAC | Porte-carte en toile olive (couture apparente), feuille d'acétate avec pinces en acier, légendes au crayon gras (`--ob-font-hand`), fiches de terrain et pochoir en plastique vert en panneaux flottants ; symboles et couleurs de la charte graphique française (personnes en vert, feu en rouge, eau en bleu, risques particuliers en orange, commandement en magenta, itinéraires en noir) |
| Table lumineuse | SITAC (carte tactique) | `<x-ob-tacmap>` : carte sous une feuille d'acétate, interrupteur de fond de carte en acier |
| Tableau à clés, plaque d'immatriculation | Véhicules : quelles clés sont sorties (activité en cours, ou prises à la main : glisser ou bouton) et par qui ; immatriculations sous forme de plaques | `<x-ob-keyboard :rails>`, `<x-ob-plate>` |
| Interrupteur à bascule | Réglages activé / désactivé sur les tableaux de commande | `<x-ob-switch name label :checked hint>` |
| Boîte de message | Toute alerte, confirmation, saisie courte | `window.obDialog.alert / confirm / prompt`, `data-confirm` (un papillon de papier à notes ; jamais les boîtes de dialogue du navigateur) |
| Filtre de période | Bilan financier, Statistiques ▸ Tableau de bord, Cotisations, Carte des activités (fil d'Ariane ou barre de la carte, à droite) | `<x-ob-timepicker from to action>` : bouton + panneau à la Grafana (plages rapides, dates absolues) ; `years` + `year` pour les pages calculées par année, `periods` + `period` ajoute une colonne « Périodes courantes » (Cotisations) ; `near` place en premier aujourd'hui, demain, cette semaine et les 7 prochains jours (Carte des activités) ; le bouton nomme la plage rapide choisie. Utilisez-le pour tout choix de période / d'année |

Le mouvement explique un déplacement et rien d'autre : une boîte de dialogue s'ouvre depuis son bouton, un
panneau d'onglet entre du côté de l'onglet quitté, une épingle vole vers la barre de navigation, une fenêtre
se réduit dans le dock, un tampon s'abat quand son état devient vrai. Rien n'est animé au chargement ni
de soi-même, sauf l'état en direct. `prefers-reduced-motion` coupe tout (`ob-motion.css`).

## 8. Application des règles

- `tests/Lint/Text/` : typographie française (`FrenchTypographyTest`), tiret demi-cadratin uniquement pour les plages hors du texte français (`EnDashTest`).
- `.husky/lint-blade-i18n.mjs` : pas de texte en dur dans Blade.
- Le reste : la relecture, et les agents IA via [AGENTS.md](../../../AGENTS.md).
