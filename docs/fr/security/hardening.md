# Renforcement de la sécurité (Renforcement)

Contrôles de défense en profondeur sous **Administration → Sécurité → Renforcement**
(`/admin/security?tab=hardening`, droit `14`). Chaque contrôle est un
paramètre stocké dans l'ancienne table `configuration`, lu par
[`App\Services\SecuritySettingService`](../../../app/Services/SecuritySettingService.php).
Trois groupes : en-têtes de sécurité HTTP, limitation des tentatives d'authentification, sécurité
des téléversements (avec analyse ClamAV facultative).

---

## En-têtes de sécurité HTTP

Appliqués par [`App\Http\Middleware\SecurityHeaders`](../../../app/Http/Middleware/SecurityHeaders.php)
sur chaque réponse web. `X-Frame-Options`, `X-Content-Type-Options`,
`Referrer-Policy` et `Permissions-Policy` sont toujours envoyés ; deux sont activables :

| Paramètre             | Défaut           | Effet                                                                                                                        |
| --------------------- | ---------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| `sec_csp_enabled`     | activé           | Émet un `Content-Security-Policy` qui restreint les origines des scripts, styles, images et connexions (les fonds de carte passent par le proxy de cartes ; une source sans cache ajoute son hôte). |
| `sec_csp_report_only` | désactivé        | Envoie la politique en `Content-Security-Policy-Report-Only` (consigne les violations sans les bloquer) : utile pour tester avant d'appliquer. |
| `sec_hsts_enabled`    | désactivé        | Émet `Strict-Transport-Security`. **Envoyé uniquement sur une vraie requête HTTPS** : un déploiement en HTTP seul n'est jamais verrouillé. |
| `sec_hsts_max_age`    | 15552000 (180 j) | Valeur `max-age` de HSTS, en secondes.                                                                                       |

> Activez HSTS seulement quand HTTPS est en place et vérifié. Dès qu'un navigateur a vu un
> `max-age` long, il refuse le HTTP simple vers votre domaine jusqu'à son expiration.

---

## Limitation des tentatives d'authentification

Le middleware `throttle:auth` (le limiteur `auth`, déclaré dans
[`AppServiceProvider`](../../../app/Providers/AppServiceProvider.php)) protège les
points d'entrée POST de connexion et de réinitialisation du mot de passe, par adresse IP du client.

| Paramètre                    | Défaut  | Effet                                  |
| ---------------------------- | ------- | -------------------------------------- |
| `sec_ratelimit_auth_enabled` | activé  | Active ou désactive la limitation.     |
| `sec_ratelimit_auth_max`     | 5       | Nombre maximal de tentatives par fenêtre. |
| `sec_ratelimit_auth_window`  | 1       | Durée de la fenêtre, en minutes.       |

Au-delà de la limite, la réponse est un HTTP 429 jusqu'à la fin de la fenêtre.

---

## Sécurité des téléversements

Chaque téléversement de fichier (photos de profil, RIB, documents de la bibliothèque, photos
d'album, icônes de grade, images de thème) passe par
[`App\Services\UploadSecurityService::assertSafe()`](../../../app/Services/UploadSecurityService.php),
qui applique deux couches.

### 1. Durcissement MIME (`sec_upload_mime_hardening`, activé par défaut)

- Refuse tout fichier dont l'extension déclarée, **à n'importe quel endroit** du nom (ainsi
  `invoice.php.png` est détecté), figure dans la liste interdite de
  [`config/uploads.php`](../../../config/uploads.php) (exécutables, scripts,
  code côté serveur).
- Refuse les fichiers dont les premiers octets (magic bytes) correspondent à une signature binaire
  dangereuse (PE/ELF/Mach-O/shebang), quelle que soit l'extension.
- Vérifie que le vrai type MIME (via `finfo`) est cohérent avec l'extension déclarée
  (avec des équivalences pour les images et les formats bureautiques en conteneur ZIP).

### 2. Analyse antivirus ClamAV (`sec_upload_scan_enabled`)

Lorsqu'elle est activée, chaque téléversement est envoyé en flux à un démon
`clamd` de [ClamAV](https://www.clamav.net/) via le protocole INSTREAM, par
[`App\Support\ClamavScanner`](../../../app/Support/ClamavScanner.php) (protocole
implémenté directement, sans dépendance Composer supplémentaire).

- Menace détectée : le téléversement est refusé et la signature est consignée.
- Démon injoignable : **ouverture par défaut (fail-open)**. Le téléversement passe
  et un avertissement est consigné, de sorte qu'une panne de clamd ne bloque jamais tous les
  téléversements. Pour fermer (fail-closed), mettez `uploads.clamav.fail_open` à `false` dans
  `config/uploads.php`.

| Paramètre                 | Défaut                      | Effet                          |
| ------------------------- | --------------------------- | ------------------------------ |
| `sec_upload_scan_enabled` | activé sous Docker, sinon désactivé | Lance ClamAV sur les téléversements. |
| `sec_clamav_host`         | `clamav`                    | Hôte de clamd.                 |
| `sec_clamav_port`         | 3310                        | Port TCP de clamd.             |

Le bouton **Tester**, à côté des champs hôte et port, vérifie la joignabilité
(`PING`/`PONG`) sans enregistrer.

---

## Faire tourner ClamAV

### Docker (par défaut)

`docker-compose.yml` fournit un service `clamav/clamav`, joignable depuis le conteneur de
l'application sous l'hôte `clamav`, port `3310`. La variable d'environnement
`SECURITY_UPLOAD_SCAN` de l'application vaut `1` par défaut sous Docker : l'analyse est donc
active d'emblée.

Le conteneur télécharge les signatures de virus au premier démarrage (quelques minutes) ; tant
qu'il n'est pas sain, le scanner s'ouvre par défaut. L'application n'attend **pas** l'état de
santé de clamav pour démarrer.

### Linux sans conteneur

Installez et lancez clamd, puis pointez l'application vers lui :

```bash
sudo apt-get update
sudo apt-get install -y clamav clamav-daemon
sudo freshclam                 # fetch initial signature database
sudo systemctl enable --now clamav-daemon
```

Exposez clamd en TCP en réglant dans `/etc/clamav/clamd.conf` :

```ini
TCPSocket 3310
TCPAddr 127.0.0.1
```

puis redémarrez : `sudo systemctl restart clamav-daemon`.

Enfin, dans **Sécurité → Renforcement**, renseignez l'hôte (par exemple `127.0.0.1`) et le port
(`3310`), activez **Analyse antivirus des téléversements**, puis utilisez **Tester** pour
vérifier que le démon répond.

### Vérification

Téléversez l'inoffensif [fichier de test EICAR](https://www.eicar.org/download-anti-malware-testfile/) :
avec l'analyse activée, il doit être refusé comme programme malveillant. Une image normale doit
toujours passer.

---

## Connexions sortantes (Réseau)

**Administration → Sécurité → Réseau** (`/admin/security?tab=network`) liste toutes les connexions que
l'application peut ouvrir, construites à partir des paramètres actifs par
[`App\Services\NetworkInventoryService`](../../../app/Services/NetworkInventoryService.php), afin que
l'équipe réseau puisse écrire les règles de pare-feu sortantes : Have I Been Pwned, chaque annuaire LDAP,
ClamAV, SMTP, la passerelle SMS, chaque source de cartes, la recherche de lieux et le géocodage (Nominatim), les codes
postaux (GeoNames), la télémétrie, chaque registre d'extensions, le disque de sauvegarde distant, le suivi
d'erreurs (GlitchTip / Sentry) et le webhook de version. La colonne « Depuis » indique si c'est le serveur ou les
navigateurs des utilisateurs qui l'ouvrent (sources de cartes non mises en cache par le serveur).

Chaque flux qui a une destination possède un bouton **Tester**, exécuté depuis le serveur
(`POST /admin/security/network/test/{flow}`, 30 par minute) :

| Flux | Test |
| --- | --- |
| Sources de cartes, recherche de lieux, géocodage, codes postaux, registres d'extensions | un GET HTTP (une tuile du monde pour les cartes) ; toute réponse, même un statut d'erreur, prouve que la sortie est ouverte |
| SMTP | une connexion TCP et la bannière `220` du serveur |
| Passerelle SMS, télémétrie, sauvegarde distante, suivi d'erreurs, webhook de version | une connexion TCP seulement : une requête pourrait envoyer un SMS, un rapport ou un événement |
| Have I Been Pwned, LDAP, ClamAV | leurs propres tests (une requête de plage, un bind, un `PING`) |
