<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/logo-dark.svg">
    <img src="public/images/logo.svg" alt="OpenBrigade" width="160">
  </picture>
</p>
<p align="center">
  <a href="README.md"><img alt="Read in English" src="https://img.shields.io/badge/lang-English-e8eef5"></a>
  <img alt="Français" src="https://img.shields.io/badge/lang-fran%C3%A7ais-1f3a5f">
</p>

# OpenBrigade

**OpenBrigade** gère une organisation de secours bénévole : centres d’incendie et de secours,
associations de secourisme, équipes de protection civile. Il planifie les activités et les gardes,
tient les dossiers des membres, leurs compétences et leurs cotisations, suit les véhicules et le
matériel, et donne aux équipes sur le terrain une SITAC et une main courante. C’est un logiciel
libre (GNU GPL v2 ou ultérieure), en français et en anglais, que vous hébergez vous-même.

OpenBrigade prend la suite d’**eBrigade**, dont l’édition libre n’est plus mise à jour depuis 2022.
Un site eBrigade 5.5 passe sur OpenBrigade en une commande, avec ses données et ses fichiers.

Deux thèmes, **Transition** pour le jour et **Nuit** pour les gardes de nuit, sur ordinateur,
tablette et téléphone :

<p align="center">
  <img src="docs/images/screenshots/devices-transition.webp" alt="Le tableau de bord dans le thème Transition sur un écran d’ordinateur, une tablette et un téléphone">
</p>
<p align="center">
  <img src="docs/images/screenshots/devices-nuit.webp" alt="Le tableau de bord dans le thème Nuit sur un écran d’ordinateur, une tablette et un téléphone">
</p>

<table>
  <tr>
    <td width="50%"><img src="docs/images/screenshots/activity.webp" alt="Une activité : programme, inscriptions, équipages, moyens, main courante et documents sur un même bureau"></td>
    <td width="50%"><img src="docs/images/screenshots/sitac.webp" alt="La SITAC d’une activité, avec son pochoir de symboles"></td>
  </tr>
  <tr>
    <td>Une activité sur son bureau</td>
    <td>SITAC</td>
  </tr>
  <tr>
    <td><img src="docs/images/screenshots/duty.webp" alt="Tableau de garde de la semaine : les membres glissés sur les gardes de jour et de nuit"></td>
    <td><img src="docs/images/screenshots/calendar.webp" alt="Le calendrier d’un membre : activités et absences"></td>
  </tr>
  <tr>
    <td>Tableau de garde</td>
    <td>Calendrier personnel</td>
  </tr>
  <tr>
    <td><img src="docs/images/screenshots/member.webp" alt="Le dossier d’un membre : carte d’identité, chiffres et chemise à onglets"></td>
    <td><img src="docs/images/screenshots/logbook.webp" alt="La main courante d’une section"></td>
  </tr>
  <tr>
    <td>Dossier d’un membre</td>
    <td>Main courante</td>
  </tr>
  <tr>
    <td><img src="docs/images/screenshots/dashboard.webp" alt="Tableau de bord avec les activités du membre, ses alertes et ses chiffres"></td>
    <td><img src="docs/images/screenshots/statistics.webp" alt="Statistiques de l’année, dessinées comme un carnet"></td>
  </tr>
  <tr>
    <td>Tableau de bord</td>
    <td>Statistiques</td>
  </tr>
</table>

---

## Ce qu’il fait

**Activités.** Planifiez toute activité (dispositif prévisionnel de secours, formation, exercice,
réunion, intervention) avec son programme, ses inscriptions, ses équipages et ses postes, ses
véhicules, son matériel et ses consommables. Demandez des renforts à d’autres équipes, trouvez des
remplaçants, tenez la main courante de l’activité, enregistrez les victimes et les centres
d’accueil, dessinez la SITAC, dimensionnez un DPS (grille RNMSC), imprimez la convention, établissez
le devis et la facture du client, saisissez les résultats de formation et imprimez les diplômes.

**Planning.** Le calendrier de chaque membre et celui de son équipe, les disponibilités, les
absences avec validation, les repos, les feuilles de temps des salariés, les remplacements, et les
tableaux de garde par jour, semaine ou mois avec les astreintes. Les membres sont glissés sur les
gardes ; le tableau montre ce qui manque.

**Membres.** L’annuaire et le trombinoscope, le dossier du membre (compétences avec dates
d’expiration, formations, cotisations, dotation, documents, historique), badges et cartes de
membre, cotisations avec fichiers de prélèvement SEPA, notes de frais, coordonnées bancaires, et
les outils RGPD : export des données, anonymisation, purge à l’échéance.

**Logistique.** Les véhicules avec leurs assurances et contrôles, le matériel et les tenues, les
consommables avec alertes de stock.

**Communication.** Messages et alertes par e-mail et SMS (SMSGateway.me, smsmode, Clickatell,
SMSEagle ou toute passerelle HTTP), une messagerie instantanée, le tableau des informations et des
consignes, et les notifications envoyées par l’application à partir de modèles modifiables.

**Documents et cartes.** Une bibliothèque de documents et des albums photo. Un seul éditeur pour
tous les documents imprimés (papier à en-tête, conventions, diplômes, badges), par section,
imprimés en PDF. Cartes des activités, des membres et des sections sur OpenStreetMap ou l’IGN, avec
un cache de tuiles pour les zones sans réseau, et la localisation d’un membre à la demande par
OwnTracks, avec son accord et pour une durée limitée.

**Statistiques.** Un tableau de bord de l’année, le rapport annuel en PDF, le bilan financier, un
générateur de rapports, et les exports Excel, CSV et PDF des listes.

**Administration.** Chaque fonctionnalité peut être désactivée. Droits par groupes, rôles
dans l’organisation, plafonds par section et dérogations individuelles. Politiques de mot de passe,
double authentification (TOTP), LDAP et Active Directory, analyse antivirus des fichiers envoyés
(ClamAV), en-têtes de sécurité. Supervision, contrôles de santé et suivi des erreurs (GlitchTip).
Sauvegardes avec copie distante (S3) et test de restauration hebdomadaire. Mode maintenance,
extensions, et une API d’import et d’export.

---

## Démarrage rapide (Docker)

Lancez l’image de la version publiée avec son `compose.yml`, sans cloner le dépôt :

```bash
mkdir openbrigade && cd openbrigade
release=https://github.com/NewhostGH/OpenBrigade/releases/download/v6.0.0-rc.1
curl -LO $release/compose.yml
curl -L -o .env $release/env.example
sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env
nano .env              # APP_URL, DB_PASSWORD et OB_DB_ROOT_PASSWORD (deux longs mots de passe aléatoires)
docker compose up -d
docker compose logs app | grep -E "login:|password:"   # premier administrateur, mot de passe à usage unique
```

**Fedora, RHEL et autres hôtes SELinux, 6.0.0-rc.1 uniquement :** le `compose.yml` de cette
version monte `.env` sans l’étiquette SELinux, si bien que l’application ne peut pas le lire :
chaque tentative de migration échoue avec `Connection refused (… Host: 127.0.0.1 …)` dans
`docker compose logs app`. Avant `docker compose up -d`, ajoutez l’étiquette :

```bash
sed -i 's#/var/www/html/.env:ro$#/var/www/html/.env:ro,z#' compose.yml
```

Déjà démarré : lancez-la, puis de nouveau `docker compose up -d`. Les versions suivantes
contiennent la correction.

Ouvrez `http://localhost:8080` et suivez l’assistant d’installation. Pour un serveur, placez-le
derrière un proxy inverse en HTTPS : voir [Installation du serveur](https://github.com/NewhostGH/OpenBrigade/wiki/Installation-du-serveur)
(ainsi que les paquets .deb et .rpm) et chaque variable dans
[Environnements](https://github.com/NewhostGH/OpenBrigade/wiki/Environnements). Pour travailler sur
le code, clonez le dépôt : [Environnement de développement](https://github.com/NewhostGH/OpenBrigade/wiki/Environnement-de-développement).

### Venir d’eBrigade

```bash
docker compose cp ebrigade.sql app:/tmp/ && docker compose cp /path/to/ebrigade app:/tmp/ebrigade
docker compose exec app php artisan ob:legacy:import /tmp/ebrigade.sql --files=/tmp/ebrigade
```

Voir [Migration de la base de données](https://github.com/NewhostGH/OpenBrigade/wiki/Migration-de-la-base-de-données).

## Documentation

La documentation est sur le [wiki](https://github.com/NewhostGH/OpenBrigade/wiki/Accueil), en
français et en anglais, publiée à partir de [`docs/`](docs/README.md) :

- [Installation du serveur](https://github.com/NewhostGH/OpenBrigade/wiki/Installation-du-serveur)
  et [environnements](https://github.com/NewhostGH/OpenBrigade/wiki/Environnements)
- [Venir d’eBrigade](https://github.com/NewhostGH/OpenBrigade/wiki/Migration-de-la-base-de-données)
- [Environnement de développement](https://github.com/NewhostGH/OpenBrigade/wiki/Environnement-de-développement)

## Contribuer

Les contributions sont les bienvenues. Voir [CONTRIBUTING.md](.github/CONTRIBUTING.md) (en
anglais) pour les branches, les commits, les pull requests, et pour signaler un bogue ou proposer
une fonctionnalité.

## Licence

GNU General Public License v2.0 ou ultérieure. Voir [LICENSE](LICENSE) ([version française](docs/legal/license-fr.txt)).

## Crédits

Développé à l’origine sous le nom d’**eBrigade** par Nicolas MARCHE (eBrigade Technologies),
Copyright © 2004-2021. Voir [les notes de version d’eBrigade](docs/legal/ebrigade-5.3.2-readme.txt).

Le logo est sous licence CC BY-SA 4.0, composé d’une fleur de lys de Bluebear2 et d’une épée
d’Archimatth (Wikimedia Commons) : voir [docs/legal/logo.md](docs/legal/logo.md).
