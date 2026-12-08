# Double authentification TOTP

OpenBrigade prend en charge la double authentification TOTP (mot de passe à usage unique basé sur
l'heure) via `laravel/fortify`. Les utilisateurs scannent un QR code avec une application
d'authentification et confirment leur identité avec un code à 6 chiffres à chaque connexion.

---

## Parcours de l'utilisateur

- **Inscription** : **Mes préférences ▸ Sécurité ▸ Double authentification** (`/personnel/{id}/preferences?tab=security&part=2fa`) →
  scannez le QR code avec une application TOTP quelconque (Google Authenticator, Aegis, Authy,
  Bitwarden, 1Password, etc.) → saisissez le code à 6 chiffres pour confirmer → conservez hors ligne les
  **codes de récupération** affichés.
- **Connexion** : après le mot de passe, si la double authentification est inscrite et confirmée, vous êtes
  redirigé vers `/totp/challenge` ; saisissez le code à 6 chiffres, ou déployez « Use a
  recovery code » pour en coller un.
- **Désactivation** : depuis cet onglet, cliquez sur **Désactiver**, puis saisissez le code
  TOTP actuel.
- **Régénérer les codes de récupération** : même page, **Régénérer les codes** (les anciens
  codes sont invalidés immédiatement).

---

## Inscription forcée par la politique de mot de passe

Quand la politique de mot de passe d'un groupe d'habilitation a **`require_2fa = true`** :

- Les utilisateurs qui ne sont pas inscrits sont connectés normalement après un mot de passe correct,
  puis immédiatement redirigés vers cet onglet avec un avertissement (le verrou de configuration ne laisse passer que lui, la déconnexion et la charte).
- Le TOTP devient obligatoire à la connexion **suivante**, une fois l'inscription faite.

Vous pouvez ainsi exiger la double authentification des administrateurs sans bloquer tous les utilisateurs.

Voir [password-policies.md](password-policies.md) pour la configuration.

---

## Détails techniques

Le TOTP est fourni par `laravel/fortify` ; seule la fonctionnalité `twoFactorAuthentication`
est activée, les routes et vues de connexion de Fortify sont désactivées.

### Colonnes du modèle User

Ajoutées à la table `pompier` :

| Colonne                     | Rôle                                           |
| --------------------------- | ---------------------------------------------- |
| `two_factor_secret`         | Secret TOTP chiffré (chiffré au repos)         |
| `two_factor_recovery_codes` | Tableau JSON chiffré des codes de récupération |
| `two_factor_confirmed_at`   | Horodatage posé quand l'utilisateur confirme son inscription |

`two_factor_secret` et `two_factor_recovery_codes` sont chiffrés par le chiffrement intégré de
Laravel (avec `APP_KEY`). Ne les exposez jamais en clair.

### Échange de session

Le défi TOTP s'intercale entre la vérification du mot de passe et la création de la session.
Après un mot de passe correct, `_totp_user_id` est stocké dans la session (l'utilisateur n'est
**pas** encore connecté) ; les routes `/totp/challenge` sont sous le middleware `guest`. Après un code valide, `completeTotpLogin()` lit l'identifiant de l'utilisateur
en attente, appelle `Auth::login()` et efface la clé de session.

### Limitation des tentatives

`App\Providers\FortifyServiceProvider` définit un limiteur `two-factor`
(**5 tentatives par minute**, indexé sur l'identifiant de l'utilisateur en attente `_totp_user_id`),
mais ce fournisseur n'est pas listé actuellement dans `bootstrap/providers.php` : le
limiteur n'est donc pas actif. Seul `App\Providers\AppServiceProvider`, qui
déclare le limiteur `auth`, démarre à coup sûr.

---

## Codes de récupération

Huit codes de 10 caractères sont générés à l'inscription. Chacun est à usage unique : il est
retiré de la liste JSON chiffrée après sa première utilisation. Quand tous les codes sont
consommés, l'utilisateur doit les régénérer depuis Mes préférences ▸ Sécurité ▸ Double authentification.

---

## Dépannage

### « Code invalide » alors que le code est correct

Les codes TOTP dépendent de l'heure. Vérifiez que l'horloge de l'appareil d'authentification
est synchronisée (NTP). Une dérive de plus de ±30 secondes provoque des échecs.
Le fournisseur Fortify accepte une fenêtre de ±1 (le code précédent et le suivant).

### Appareil perdu, aucun code de récupération

Un administrateur disposant d'un accès shell peut désactiver la double authentification directement :

```bash
php artisan tinker
>>> \App\Models\User::where('P_CODE','SP001')->first()->forceFill([
...     'two_factor_secret' => null,
...     'two_factor_recovery_codes' => null,
...     'two_factor_confirmed_at' => null,
... ])->save();
```

Avec Docker Compose :

```bash
docker compose exec app php artisan tinker
```
