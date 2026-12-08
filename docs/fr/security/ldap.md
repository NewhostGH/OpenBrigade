# Authentification LDAP / Active Directory

OpenBrigade peut déléguer la vérification des mots de passe à un ou plusieurs annuaires LDAP
(OpenLDAP, Active Directory, FreeIPA, etc.) via
`directorytree/ldaprecord-laravel`.

Les comptes utilisateurs locaux dans `pompier` restent nécessaires : LDAP remplace seulement
la vérification du mot de passe. Les groupes, les droits et toutes les autres données de profil
restent dans la base OpenBrigade.

---

## Fonctionnement

1. L'utilisateur saisit son identifiant et son mot de passe sur la page de connexion.
2. `AuthService` recherche le compte local `pompier`.
3. `LdapAuthService` essaie chaque domaine activé (table `ldap_domains`, par ordre de
   priorité) : le mode **bind** (par défaut) se lie avec le compte de service, recherche
   le DN de l'utilisateur, puis se lie en tant que lui ; le mode **UPN** (raccourci AD) construit
   le DN de liaison sous la forme `{login}{upn_suffix}` et se lie directement.
4. Une liaison réussie signifie que le mot de passe est correct ; le reste du processus de
   connexion (contrôles de verrouillage, TOTP, création de session) se déroule normalement.

Chaque annuaire répond l'une de ces trois choses (`LdapAuthService::authenticate()`) :

| Réponse | Quand | Connexion |
| --- | --- | --- |
| acceptée | un domaine lie l'utilisateur et ses règles d'UO autorisent le compte | entrée |
| refusée | un domaine connaît le compte mais refuse le mot de passe, ou ses règles d'UO refusent le compte | refusée, **quel que soit le mot de passe local** |
| inconnue | aucun domaine ne connaît l'identifiant (la recherche ne trouve rien), ou aucun domaine ne répond | le mot de passe local (`pompier.P_MDP`) décide |

En mode `upn`, Active Directory refuse de la même façon un compte inconnu et un mauvais mot de
passe (« data 52e ») : après une liaison refusée, le compte de service recherche l'identifiant.
Sans compte de service, seul « data 525 » (utilisateur introuvable) compte comme inconnu : donnez
donc un compte de service aux domaines UPN si les comptes uniquement locaux doivent pouvoir se
connecter.

Ainsi, un compte d'annuaire ne se connecte jamais avec un ancien mot de passe OpenBrigade, et les
comptes qui n'existent que dans OpenBrigade (un administrateur local, un formateur externe)
gardent leur mot de passe local. Si tous les annuaires sont injoignables, les mots de passe
locaux fonctionnent : laissez vides ou inconnus les hachages locaux des comptes d'annuaire quand ce
n'est pas acceptable.

Sans domaine activé, LDAP est désactivé et les hachages de mot de passe locaux sont utilisés.

---

## L'écran de connexion

Un champ « Identifiant » et un mot de passe, comme dans eBrigade ; **aucun choix d'annuaire et aucune option
pour cela**. Les membres ne savent pas quel annuaire les contient, et la réponse vient déjà du
compte : les domaines sont essayés par ordre de priorité et le premier qui connaît l'identifiant
décide. L'identifiant du membre (`P_CODE`) ou son e-mail doit correspondre au filtre de recherche
de l'annuaire (`sAMAccountName`, `userPrincipalName`, `uid` ou `mail`). Deux annuaires qui
connaissent le même identifiant se départagent par la priorité, ou par des règles d'UO (`deny`
d'un côté).

---

## Configurer les domaines (interface d'administration)

**Administration → Sécurité → Authentification** gère les domaines LDAP : ajout,
modification, suppression, test de connexion, configuration des correspondances d'attributs et
des règles d'UO. Ils sont stockés dans `ldap_domains` (modèle `App\Models\LdapDomain`) et essayés
par ordre croissant de `priority`.

Chaque domaine comporte : `name`, `enabled`, `priority`, `host`, `port`, `base_dn`,
`username`/`password` (compte de service), `timeout`, `use_tls`,
`use_starttls`, `auth_method` (`bind`/`upn`), `upn_suffix`, `user_filter`,
`restrict_to_ou`.

- **Correspondances d'attributs** (`App\Models\LdapAttributeMap`) : copient un attribut LDAP
  dans un champ local de `pompier` après une liaison réussie, avec un indicateur `overwrite`.
- **Règles d'UO** (`App\Models\LdapOuRule`, par ordre de priorité) : `allow`/`deny` une UO
  (avec éventuellement un filtre LDAP supplémentaire), ou `assign` un groupe ou une section aux
  utilisateurs qui s'y trouvent.
- **Test de connexion** : `POST /admin/security/ldap/{id}/test` (route
  `admin.ldap.test`) tente uniquement une liaison avec le compte de service, pas l'authentification
  d'un utilisateur final.

---

## Méthodes d'authentification

- **`bind`** (par défaut, OpenLDAP/FreeIPA/générique) : le compte de service
  (identifiant et mot de passe du domaine) recherche le DN de l'utilisateur,
  puis se lie en tant que lui. Le filtre doit correspondre à exactement une entrée par
  identifiant ; par défaut, il essaie `uid` et `mail` :
  `(&(objectClass=person)(|(uid={login})(mail={login})))`. Pour Active
  Directory :
  `(&(objectClass=user)(|(sAMAccountName={login})(userPrincipalName={login})))`
- **`upn`** (Active Directory, aucune recherche nécessaire) : construit le DN de liaison sous la forme
  `{login}{upn_suffix}` ; les identifiants du compte de service ne servent qu'au
  bouton de test de connexion. Exemple de suffixe : `@corp.example.com`.

---

## Chiffrement en transit

Les déploiements de production **doivent** utiliser TLS ou STARTTLS. LDAP en TCP simple
expose les mots de passe pendant leur transit.

| Option   | Paramètres du domaine | Remarques                                        |
| -------- | --------------------- | ------------------------------------------------ |
| LDAPS    | TLS activé, port 636  | Enveloppe toute la connexion dans TLS. Recommandé. |
| STARTTLS | STARTTLS activé, port 389 | Passe en chiffré après la connexion. Vérifiez la prise en charge par le serveur. |
| Aucune   | les deux désactivés   | Uniquement pour le développement local / localhost. |

---

## Remarques sur les comptes locaux

- Les hachages de `pompier.P_MDP` ne sont consultés que pour les comptes qu'aucun
  annuaire ne connaît (voir le tableau ci-dessus). Désactiver LDAP revient aux hachages locaux
  pour tout le monde.
- L'historique et l'expiration des mots de passe (`P_MDP_EXPIRY`) viennent toujours de la
  politique de mot de passe, pas des attributs LDAP.
- Changer un mot de passe depuis OpenBrigade ne **répercute pas** le changement dans
  LDAP. Les utilisateurs doivent changer leur mot de passe avec les outils de l'annuaire.
- Les compteurs d'échecs (`P_PASSWORD_FAILURE`) et les verrouillages sont suivis
  localement dans `pompier`, quelle que soit la politique de l'annuaire.

---

## Tester avec Active Directory

`docker-compose.yml` contient un contrôleur de domaine Samba AD dans le profil `ldap`
(`COMPOSE_PROFILES=dev,ldap docker compose up -d`) : domaine `OPENBRIGADE.TEST`, domaine NetBIOS
`OPENBRIGADE`, mot de passe administrateur `OB_SAMBA_ADMIN_PASSWORD` (sinon une valeur par défaut réservée au développement).
Il nécessite `SYS_ADMIN` et conserve les ACL AD dans l'attribut étendu `user.NTACL` : il fonctionne donc aussi
sur un hôte Docker qui est lui-même un conteneur LXC non privilégié. Ne le démarrez jamais sur un hôte de
production.

Créez le compte d'annuaire d'un membre (l'identifiant doit être le `P_CODE` d'un membre) :

```bash
docker exec openbrigade_samba_ad samba-tool user create jdupont 'Ad-Secret-1!' \
  --given-name=Jean --surname=Dupont --mail-address=jean.dupont@openbrigade.test
```

Ajoutez ensuite un domaine dans Administration → Sécurité → Authentification :

| Champ | Valeur |
| --- | --- |
| Hôte / port | `samba-ad` / `636`, TLS activé (LDAPS) |
| Base DN | `DC=openbrigade,DC=test` |
| Compte de service | `Administrator@openbrigade.test` et le mot de passe administrateur |
| Méthode | `upn`, suffixe `@openbrigade.test` (ou `bind` avec le filtre ci-dessous) |
| Filtre | `(&(objectClass=user)(\|(sAMAccountName={login})(userPrincipalName={login})))` |

`tests/Feature/LdapDirectoryTest.php` s'exécute sur cet annuaire (il crée et supprime son propre
compte) et se saute lui-même quand `samba-ad:636` ne répond pas.

Le service comporte deux ajustements pour un hôte Docker qui est lui-même un conteneur non privilégié
(LXC sur Proxmox) : les ACL AD sont conservées dans `user.NTACL` et les identifiants de compte commencent à 30000, dans les
65536 identifiants mappés (au-delà, le provisionnement échoue sur un `chown` en erreur).

Active Directory refuse les liaisons simples en LDAP non chiffré (`ldap server require strong auth`), d'où
LDAPS. Le certificat de Samba est auto-signé : la pile de test règle `LDAPTLS_REQCERT=never` sur le conteneur
de l'application. En production, faites plutôt confiance à l'autorité de certification de l'annuaire (montez-la et réglez `LDAPTLS_CACERT`).

**Alternative plus légère** (OpenLDAP, sans spécificités AD) : l'image Bitnami dans un
`docker-compose.override.yml`, `bitnami/openldap` avec `LDAP_ROOT=dc=local,dc=com`, utilisateurs dans
`ou=users,dc=local,dc=com`, filtre `(&(objectClass=inetOrgPerson)(uid={login}))`, port `1389`,
sans TLS.
