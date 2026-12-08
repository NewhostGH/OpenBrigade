# Politiques de mot de passe

OpenBrigade prend en charge des politiques de mot de passe nommées, attribuables à chaque groupe
d'habilitation. Des groupes différents (par exemple les membres ordinaires et les administrateurs)
peuvent avoir des règles différentes de longueur, de complexité, d'expiration et de verrouillage.

---

## Concepts

### Table des politiques

Les politiques sont dans la table `ob_password_policy`. Chaque ligne comporte :

| Colonne             | Description                                                   |
| ------------------- | ------------------------------------------------------------- |
| `name`              | Libellé lisible                                               |
| `min_length`        | Nombre minimal de caractères (le NCSC recommande ≥ 12)        |
| `require_uppercase` | Impose au moins un A-Z                                        |
| `require_lowercase` | Impose au moins un a-z                                        |
| `require_digits`    | Impose au moins un 0-9                                        |
| `require_special`   | Impose au moins un caractère non alphanumérique               |
| `expiry_days`       | Jours avant l'expiration du mot de passe (0 = jamais)         |
| `max_attempts`      | Échecs avant verrouillage (0 = désactivé)                     |
| `blocklist_check`   | Refuse les mots de passe courants ou connus comme compromis   |
| `require_2fa`       | Impose l'inscription TOTP aux utilisateurs des groupes qui utilisent cette politique |
| `is_default`        | Une seule ligne peut servir de repli aux groupes sans politique |

### Ordre de résolution

Pour appliquer une politique à un utilisateur :

1. La politique attribuée au groupe principal de l'utilisateur (`GP_ID`)
2. La politique attribuée à son groupe secondaire (`GP_ID2`)
3. La ligne `is_default = true`
4. Le repli NCSC codé en dur (12 caractères, sans complexité, sans expiration, liste de blocage activée)

### Attribution aux groupes

Chaque ligne `ob_group` possède une clé étrangère `password_policy_id` nullable. Attribuer une
politique à un groupe y soumet tous ses membres. Un groupe sans politique
hérite de la politique par défaut.

---

## Recommandations suivies

### NCSC (National Cyber Security Centre britannique)

<https://www.ncsc.gov.uk/collection/passwords/updating-your-approach>

Appliquées par défaut : longueur minimale de **12 caractères** (la longueur est le principal
facteur de robustesse) ; **aucune exigence de complexité** (une complexité imposée affaiblit les
mots de passe en pratique) ; **aucune rotation forcée** (une expiration systématique provoque des
incrémentations prévisibles comme `Spring2024!` → `Summer2024!`) ; **blocage des mots de passe
prévisibles ou compromis** (voir [Liste de blocage](#liste-de-blocage)) ; **limitation des
échecs** (5 à 10 tentatives avant verrouillage est le bon compromis).

### ANSSI (Agence nationale de la sécurité des systèmes d'information)

<https://cyber.gouv.fr/publications/recommandations-relatives-lauthentification-multifacteur-et-aux-mots-de-passe>

Modèle par niveaux fondé sur l'entropie et le contexte d'authentification :

| Niveau | Longueur min. | Types de caractères min. |
| ---- | ----------- | -------------------- |
| 1    | 12          | 4                    |
| 2    | 14          | 3                    |
| 3    | 16          | 2                    |
| 4    | 20          | 1                    |

Pour les comptes privilégiés (administrateurs), l'ANSSI exige l'authentification multifacteur en plus
d'un mot de passe robuste : attribuez au groupe administrateur une politique avec `min_length = 16`, au
moins 2 types de caractères exigés et `require_2fa = true`.

---

## Gérer les politiques

Les politiques se gèrent sous **Administration → Sécurité → Mot de passe**.

**Créer** : **Nouvelle politique** → nom, longueur, options à activer → sélectionnez les
groupes d'habilitation dans la colonne de droite → enregistrez. Une seule politique peut être la
**Politique par défaut** ; définir une nouvelle politique par défaut supprime la précédente.

**Modifier ou supprimer** : boutons crayon et corbeille dans le tableau des politiques. La politique
par défaut ne peut pas être supprimée.

### Configuration recommandée pour la plupart des déploiements

| Groupe         | Politique                                                                                               |
| -------------- | ------------------------------------------------------------------------------------------------------- |
| Membres        | Politique par défaut, profil NCSC (12 caractères, liste de blocage, 10 tentatives, sans expiration)     |
| Administrateurs | Politique administrateur, niveau 3 de l'ANSSI (16 caractères, majuscules + chiffres, liste de blocage, 5 tentatives, `require_2fa = true`) |

---

## Liste de blocage

Quand une politique a `blocklist_check = true`, `PasswordPolicyService` refuse :

- **Les schémas triviaux** : un seul caractère répété (`aaaaaaa`) et les suites
  croissantes ou décroissantes de 5 caractères ou plus (`abcdefg`, `123456`).
- **Les fuites connues** : lors des changements de mot de passe (pas à la connexion, pour éviter la latence),
  vérification auprès de l'API de k-anonymat Have I Been Pwned via `Password::uncompromised()` de
  Laravel. Ouverture par défaut si l'API est injoignable.

---

## Exigence de double authentification

Quand une politique a `require_2fa = true` :

- Après une connexion réussie par mot de passe, si l'utilisateur n'a **pas inscrit le TOTP**, il est
  connecté puis immédiatement redirigé vers Mes préférences ▸ Sécurité ▸ Double authentification avec un avertissement.
- Une fois inscrit, les connexions suivantes exigent le code TOTP avant de se terminer.

Voir [totp.md](totp.md) pour le déroulement complet du TOTP.
