# E-mail notifications

Administration ▸ Notifications (permission 14). Every e-mail OpenBrigade sends to members
goes through the notification engine, except account messages (password reset).

| Tab | What it does |
| --- | ------------ |
| Paramètres d'envoi | `mail_allowed` switch and SMTP settings (SMS: [sms.md](sms.md)) |
| Notifications | One notification per event: on/off, template, recipients |
| Modèles | HTML templates (editor, tags, live preview) |
| Mise en page | Shared banner colour, logo, header, signature and footer |
| File d'attente | Every mail queued: status, content, retry, purge |

## Events

| Event | Raised when |
| ----- | ----------- |
| `activite.creee` | An activity is created (not hidden) |
| `activite.inscriptions` | Notifier ▸ Ouvrir les inscriptions |
| `activite.validation` / `activite.validation_renfort` | Notifier ▸ Envoyer la validation (closed activity); the second goes to reinforcement leads |
| `activite.annulation` | Notifier ▸ Envoyer l'annulation (cancelled activity) |
| `activite.desinscription` / `activite.absence` | A participant is removed / reported absent |
| `activite.inscription_salarie` / `_renfort_cloture` / `_exterieure` | A registration needs a manager's attention (legacy rules) |
| `activite.remplacement` | A replacement is requested, accepted, refused, approved or rejected (replaced person, substitute, responsables, permission 21) |
| `activite.formation_resultats` | Activité ▸ Résultats saved with trainees passed (initial, continuing or MAC training) |
| `activite.diplomes_a_imprimer` | Same, for an initial training of a printable national competence (permission 48 at national level) |
| `renfort.demande` | A reinforcement request is sent to a section |
| `activite.rappel` | `ob:reminders:activities` (daily 18:00): participations flagged "rappel la veille" on a shift starting tomorrow |
| `activite.statistiques_manquantes` | `ob:reminders:activities`: main activity of a type with statistics, ended 3 days ago, none entered |
| `activite.devis` | A quote amount is set or changed on Activité ▸ Facturation (accounting notification holders, permission 35) |
| `garde.tableau_publie` | Garde ▸ Tableau de garde ▸ Publier, with "Prévenir par e-mail" ticked: each person on duty gets their shifts |
| `chat.message` | A message is posted in the general room of Communication ▸ Chat (holders of permission 62) |
| `information.publiee` | Tableau d'affichage: a news item or instruction is published with "Prévenir par e-mail" (permission 58 in the section and its sub-sections, and the author) |
| `note.soumise` | A member submits an expense note (validators, permissions 73/74, in the note's section) |
| `note.statut` | An expense note is validated, rejected, reimbursed or cancelled (its beneficiary) |
| `note.a_rembourser` | An expense note is fully validated (treasury, permission 75) |
| `competence.expiration` | `php artisan ob:reminders:expiry` (daily 07:00) |

Messages written in Communication ▸ Écrire un message (permission 43) use the same layout and
queue (event `message.libre`, no notification to configure). Their body accepts the common
tags, for example `##destinataire.prenom##`. Limits: 400 e-mail and 200 SMS recipients; SMS
need permission 23 and are logged in the SMS history.

Communication ▸ Alerte (permission 43) sends the same kind of message, without a recipient
limit, to every active internal member of a section and its subsections (home section,
secondary membership or organigramme role), optionally narrowed to holders of a competence
that has not expired and/or members available on a date. Queue event: `message.alerte`.

The factory notifications reproduce the eBrigade messages. "Rétablir le paramétrage
d'origine" restores an event's template and recipients.

A new participation gets "rappel la veille" when the member holds permission 72 and did not
opt out of it; it can be changed in the participant's edit window on the activity.
`php artisan ob:reminders:activities --date=Y-m-d` runs the reminders as if on that day.

## Templates

- Subject and HTML body, plus an optional text version (generated from the HTML when empty).
- Tags, inserted with the tag picker:

  | Syntax | Effect |
  | ------ | ------ |
  | `##activite.libelle##` | Value, HTML-escaped |
  | `##FOREACH participants## ##participant.nom## ##ENDFOREACH participants##` | Repeated for each row |
  | `##IF activite.motif## … ##ELSE activite.motif## … ##ENDIF activite.motif##` | Shown only when the tag (or list) has a value |

- Links may point at a tag: `href="##activite.lien##"`.
- HTML is sanitised on save (`symfony/html-sanitizer`): no scripts, frames, forms or event handlers.
- A template can serve several notifications; it cannot be deleted while in use.

## Recipients

| Type | Who |
| ---- | --- |
| Selon l'élément | Roles of the item: responsables, participants, person concerned… and section addresses (secretariat, training, watch) |
| Permission | Holders of a permission in a section scope (organising section, its subtree, the person's section…) |
| Rôle de l'organigramme | Holders of a role in a section scope |
| Groupe | Members of a global group |
| Adresses fixes | Any e-mail address |

Recipients chosen by permission can opt out in Mes préférences ▸ Notifications
(`notification_block`); the others always receive the mail. Each address receives one copy.

## Mail queue

- Rendering happens when the event is raised; each mail is stored in `ob_mail_queue` and
  sent by the `SendQueuedMail` job, so the queue worker must run (see
  [observability.md](observability.md)).
- Statuses: *En attente*, *Envoyé*, *Échec* (error kept on the row). Failed mails are not
  retried automatically: use "Renvoyer" or "Renvoyer les échecs".
- "Purger" deletes mails sent more than 30 days ago.
- Nothing is queued while `mail_allowed` is off.
- Development: the `dev` compose profile starts Mailpit, which catches every mail (web UI on
  port 8025).
