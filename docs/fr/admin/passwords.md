# Réinitialisation du mot de passe (guide d'administration)

Les membres réinitialisent eux-mêmes leur mot de passe depuis la page de connexion (« Mot de passe oublié ? ») : ils
indiquent leur identifiant ou leur adresse e-mail, confirment avec le lien reçu par e-mail (valable
24 heures) et reçoivent un mot de passe temporaire à changer à leur prochaine connexion. Cela nécessite que
l'envoi d'e-mails soit activé (Administration ▸ Notifications).

Un responsable envoie de nouveaux identifiants depuis la fiche du membre (onglet Accès, bouton « Identifiants »). Sans
e-mail, ou pour un compte que personne ne peut ouvrir, un administrateur disposant d'un accès shell réinitialise
le mot de passe avec la commande Artisan ci-dessous.

---

## Commande Artisan (recommandée)

```bash
php artisan ob:user:reset-password
```

La commande est entièrement interactive : elle demande l'identifiant du compte, affiche les
détails du compte, demande le nouveau mot de passe (deux fois) et vous laisse choisir si
le changement est forcé à la prochaine connexion et si un compte verrouillé doit être débloqué.

**Avec Docker Compose :**

```bash
docker compose exec app php artisan ob:user:reset-password
```

### Mode non interactif (scripts)

Toutes les questions peuvent être évitées par des options, pour les scripts :

```bash
php artisan ob:user:reset-password SP001 \
  --password="TemporaryPass1!" \
  --force-change \
  --unblock
```

| Option           | Description                                      |
| ---------------- | ------------------------------------------------ |
| `identifier`     | Argument positionnel (matricule (`P_CODE`) ou e-mail) |
| `--password=`    | Nouveau mot de passe (évite la question interactive) |
| `--force-change` | Force l'utilisateur à changer son mot de passe à la prochaine connexion |
| `--unblock`      | Remet `GP_ID` à 1 si le compte est bloqué       |

---

## Réinitialisation manuelle avec Tinker (solution de repli)

Si la commande Artisan n'est pas disponible, utilisez le REPL Tinker (préfixez par
`docker compose exec app` sous Docker) :

```bash
php artisan tinker --execute="
\$u = App\Models\User::where('P_CODE', 'SP001')->firstOrFail();
\$u->forceFill([
    'P_MDP'              => password_hash('TemporaryPass1!', PASSWORD_DEFAULT),
    'P_MDP_EXPIRY'       => now()->toDateString(),
    'P_PASSWORD_FAILURE' => null,
])->save();
echo 'Done: ' . \$u->P_NOM . ' ' . \$u->P_PRENOM . PHP_EOL;
"
```

Remplacez `SP001` par le **matricule** du membre (`P_CODE`) et
`TemporaryPass1!` par un mot de passe temporaire de votre choix. Régler `P_MDP_EXPIRY` sur la
date du jour force un changement à la première connexion ; videz-le (`null`) pour l'éviter.

---

## Débloquer un compte verrouillé (Tinker)

Si un compte est bloqué (`GP_ID = -1`) et pas seulement doté d'un mauvais mot de passe,
il faut aussi effacer l'indicateur de blocage :

```php
$u = App\Models\User::where('P_CODE', 'SP001')->firstOrFail();

$u->forceFill([
    'GP_ID'              => 1,     // restore to default group
    'P_MDP'              => password_hash('TemporaryPass1!', PASSWORD_DEFAULT),
    'P_MDP_EXPIRY'       => now()->toDateString(),
    'P_PASSWORD_FAILURE' => null,
])->save();
```

L'option `--unblock` de `ob:user:reset-password` fait cela en une seule étape.

---

## Stockage des mots de passe

| Champ                | Table     | Description                                                             |
| -------------------- | --------- | ----------------------------------------------------------------------- |
| `P_MDP`              | `pompier` | Hachage bcrypt (ou MD5 pour les anciens comptes pas encore migrés)      |
| `P_MDP_EXPIRY`       | `pompier` | Date après laquelle le mot de passe est considéré comme expiré ; `null` = aucune expiration |
| `P_PASSWORD_FAILURE` | `pompier` | Compteur d'échecs de connexion consécutifs ; `null` = aucun échec       |

Les anciens hachages MD5 sont automatiquement convertis en bcrypt à la prochaine connexion
réussie du membre : aucune migration manuelle n'est nécessaire.

---

## Voir aussi

- `app/Console/Commands/UserResetPassword.php` : la commande Artisan
- `app/Services/Auth/AuthService.php` : connexion, mise à niveau du hachage, suivi des échecs
