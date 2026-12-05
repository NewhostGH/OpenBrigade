# SMS gateway

OpenBrigade sends SMS through a **provider-agnostic** layer: pick the provider
and paste its credentials in Administration ▸ Notifications, no code changes.

- **`App\Services\Sms\SmsManager`**: resolves and caches the configured
  driver, forwards sends.
- **`App\Contracts\SmsSender`**: one-method contract every driver implements
  (`send(SmsMessage): SmsResult`).
- **`App\Notifications\Channels\SmsChannel`**: lets notifications declare
  `'sms'` in `via()` and implement `toSms($notifiable)`.

Recipient numbers come from `routeNotificationForSms()` (`User` uses
`P_PHONE2`, falling back to `P_PHONE`).

## Drivers

| Provider       | Behavior                                                                 |
| -------------- | ------------------------------------------------------------------------ |
| `log`          | **Default.** Writes the message to the log and sends nothing. Send-safe. |
| `null`         | Silently discards every message.                                         |
| `smsgatewayme` | Sends via a device registered on [SMSGateway.me](https://smsgateway.me). |
| `smsmode`      | [smsmode](https://www.smsmode.com) REST API (API-key auth).              |
| `clickatell`   | Clickatell one-API (`platform.clickatell.com`, API-key auth).            |
| `smseagle`     | Self-hosted [SMSEagle](https://www.smseagle.eu) appliance (APIv2).       |
| `http`         | Generic gateway: a URL template you fill with placeholders.              |

Keep the provider on `log` in any environment where real SMS must never be sent
(local, staging).

> **Balance / credits are not ported.** The legacy `getSMSCredit_*` /
> `show_sms_account_balance` helpers (remaining-credit display) have no
> equivalent: the `SmsSender` contract only sends. Check credit on the
> provider's own dashboard.

## Configuring from the admin UI (Administration ▸ Notifications)

The gateway is stored in four `configuration` rows. Changes apply immediately
(`App\Services\SmsSettingService` resolves at send time). With no provider set,
SMS go to the log.

| Setting row    | Meaning                                                              |
| -------------- | -------------------------------------------------------------------- |
| `sms_provider` | Driver name (see the table above)                                    |
| `sms_user`     | Sender id for smsmode, unused by the others                          |
| `sms_password` | API key / token / secret for the selected driver                     |
| `sms_api_id`   | Device ID (SMSGateway.me), host (SMSEagle), or URL template (`http`) |

The generic `http` driver sends a GET request to its URL template, where
`{to}`, `{message}`, `{from}` and `{token}` are replaced (URL-encoded) on send.
The sender shown to recipients, where the provider allows it, is `OpenBrigade`
(`config/sms.php`).

Legacy spellings of the provider (`smsgateway.me`, `smsgateway`) are
normalized. An unknown provider resolves to the `null` driver (SMS disabled)
with a warning in the log rather than an error.

## Configuring SMSGateway.me

Relays messages through an Android phone running its app, no per-message
carrier contract required.

1. Install the **SMSGateway.me** app on an Android device with an active SIM,
   sign in / create an account at <https://smsgateway.me>.
2. The device registers itself; note its **Device ID** (Devices page).
3. Create an **API token**: Account → *API Tokens* → generate a token.
4. In Administration ▸ Notifications, choose SMSGateway.me, paste the token as
   the password and the Device ID as the API id.

Messages are POSTed to `{endpoint}/message/send` with the token in the
`Authorization` header.

## Enabling / disabling SMS globally

Independent of the driver, SMS can be hard-disabled with the
`sms_allowed` application setting (`configuration` table): set it to `0` and
`NotificationService::sendSms()` becomes a no-op. When the setting is absent,
SMS is allowed (the default driver is the send-safe `log` driver).

## Testing

```bash
# Uses the configured provider (the log driver just records it):
php artisan tinker
>>> app(\App\Services\NotificationService::class)->sendSms('+33612345678', 'Test OpenBrigade');
```

With the `log` provider, check `storage/logs/laravel.log` for the recorded
message.

## Adding another provider

Implement `App\Contracts\SmsSender`, drop the class under
`app/Services/Sms/Drivers/`, and add a `match` arm in `SmsManager::resolve()`
plus a config block under `config/sms.php`. Nothing else changes.
