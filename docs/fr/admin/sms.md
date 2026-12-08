# Passerelle SMS

OpenBrigade envoie les SMS par une couche **indépendante du fournisseur** : choisissez le fournisseur
et collez ses identifiants dans Administration ▸ Notifications, sans modifier le code.

- **`App\Services\Sms\SmsManager`** : résout et met en cache le pilote
  configuré, transmet les envois.
- **`App\Contracts\SmsSender`** : contrat à une seule méthode que chaque pilote implémente
  (`send(SmsMessage): SmsResult`).
- **`App\Notifications\Channels\SmsChannel`** : permet aux notifications de déclarer
  `'sms'` dans `via()` et d'implémenter `toSms($notifiable)`.

Les numéros des destinataires viennent de `routeNotificationForSms()` (`User` utilise
`P_PHONE2`, avec repli sur `P_PHONE`).

## Pilotes

| Fournisseur    | Comportement                                                             |
| -------------- | ------------------------------------------------------------------------ |
| `log`          | **Par défaut.** Écrit le message dans le journal et n'envoie rien. Sans risque d'envoi. |
| `null`         | Écarte silencieusement tous les messages.                                |
| `smsgatewayme` | Envoie via un appareil enregistré sur [SMSGateway.me](https://smsgateway.me). |
| `smsmode`      | API REST de [smsmode](https://www.smsmode.com) (authentification par clé d'API). |
| `clickatell`   | One-API de Clickatell (`platform.clickatell.com`, authentification par clé d'API). |
| `smseagle`     | Appliance [SMSEagle](https://www.smseagle.eu) auto-hébergée (APIv2).     |
| `http`         | Passerelle générique : un modèle d'URL que vous complétez avec des variables. |

Laissez le fournisseur sur `log` dans tout environnement où de vrais SMS ne doivent jamais partir
(local, préproduction).

> **Le solde et les crédits ne sont pas repris.** Les anciennes fonctions `getSMSCredit_*` /
> `show_sms_account_balance` (affichage du crédit restant) n'ont pas
> d'équivalent : le contrat `SmsSender` ne fait qu'envoyer. Consultez votre crédit sur le
> tableau de bord du fournisseur.

## Configurer depuis l'interface d'administration (Administration ▸ Notifications)

La passerelle est stockée dans quatre lignes de `configuration`. Les changements s'appliquent immédiatement
(`App\Services\SmsSettingService` résout au moment de l'envoi). Sans fournisseur défini,
les SMS vont dans le journal.

| Ligne de paramètre | Signification                                                      |
| -------------- | -------------------------------------------------------------------- |
| `sms_provider` | Nom du pilote (voir le tableau ci-dessus)                            |
| `sms_user`     | Identifiant d'expéditeur pour smsmode, inutilisé par les autres      |
| `sms_password` | Clé d'API / jeton / secret du pilote sélectionné                     |
| `sms_api_id`   | Identifiant de l'appareil (SMSGateway.me), hôte (SMSEagle) ou modèle d'URL (`http`) |

Le pilote générique `http` envoie une requête GET à son modèle d'URL, où
`{to}`, `{message}`, `{from}` et `{token}` sont remplacés (encodés pour une URL) à l'envoi.
L'expéditeur affiché aux destinataires, quand le fournisseur le permet, est `OpenBrigade`
(`config/sms.php`).

Les anciennes graphies du fournisseur (`smsgateway.me`, `smsgateway`) sont
normalisées. Un fournisseur inconnu se résout en pilote `null` (SMS désactivés)
avec un avertissement dans le journal plutôt qu'une erreur.

## Configurer SMSGateway.me

Relaie les messages par un téléphone Android qui exécute son application, sans contrat d'opérateur
par message.

1. Installez l'application **SMSGateway.me** sur un appareil Android avec une carte SIM active,
   connectez-vous ou créez un compte sur <https://smsgateway.me>.
2. L'appareil s'enregistre de lui-même ; notez son **Device ID** (page Devices).
3. Créez un **jeton d'API** : Account → *API Tokens* → générez un jeton.
4. Dans Administration ▸ Notifications, choisissez SMSGateway.me, collez le jeton comme
   mot de passe et le Device ID comme identifiant d'API.

Les messages sont envoyés en POST à `{endpoint}/message/send` avec le jeton dans l'en-tête
`Authorization`.

## Activer ou désactiver les SMS globalement

Indépendamment du pilote, les SMS peuvent être désactivés d'office avec le
paramètre d'application `sms_allowed` (table `configuration`) : mettez-le à `0` et
`NotificationService::sendSms()` ne fait plus rien. Quand le paramètre est absent,
les SMS sont autorisés (le pilote par défaut est le pilote `log`, sans risque d'envoi).

## Tester

```bash
# Uses the configured provider (the log driver just records it):
php artisan tinker
>>> app(\App\Services\NotificationService::class)->sendSms('+33612345678', 'Test OpenBrigade');
```

Avec le fournisseur `log`, consultez `storage/logs/laravel.log` pour voir le message
enregistré.

## Ajouter un autre fournisseur

Implémentez `App\Contracts\SmsSender`, placez la classe sous
`app/Services/Sms/Drivers/` et ajoutez une branche `match` dans `SmsManager::resolve()`
ainsi qu'un bloc de configuration sous `config/sms.php`. Rien d'autre ne change.
