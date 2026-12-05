# Personal data (GDPR)

What OpenBrigade holds, the tools it gives the data controller (the organisation) and what
stays to the organisation. Owner of this topic; listed in the [docs index](../README.md).

## Processing register (template)

Fill in the controller, DPO and legal bases for your organisation; the categories below are what
the application stores.

| Processing | Data | Who sees it | Retention in OpenBrigade |
| --- | --- | --- | --- |
| Member management | Identity, birth date and place, contact details, emergency contact, photo, grade, status, sections, custom fields | Members with permission 2 (personal data) in the member's section; the member | Until anonymised (manual or retention period) |
| Competences and training | Competences, expiry dates, training records, diplomas | Permission 56 and the member | As member data |
| Activities and duty | Registrations, participations, functions, hours, availability, absences | Activity managers (15), duty managers (5, 6), the member | Kept for statistics; identity removed when the member is anonymised |
| Dues and expense notes | Payments, bank details (IBAN), expense notes and receipts | Treasury permissions (53, 73-75), the member | As member data; bank details removed on anonymisation |
| Victims (DPS) | Initials (full names only if *store_confidential_data* is on), age, sex, nationality, state, care, transport, PSE/PSSP assessment | Activity managers (15), chiefs, PC operators | Identity removed after the victim retention period |
| Geolocation | Home position (if geocoding is on), shared GPS position | Permission 76 / geolocation rights | Removed on anonymisation |
| Security logs | Logins (IP, browser), audit of actions, who opened a member's record | Administrators (14) | `ob:logs:prune` retention (Administration ▸ Journalisation) |

## Tools

| Right | Where |
| --- | --- |
| Access / portability | *Mon compte ▸ Charte* ▸ **Télécharger mes données** (JSON); for a request received by the organisation: member page ▸ export button (permission 2) |
| Erasure | Member page of a **former** member ▸ **Anonymiser** (permission 2 in the member's section). Identity, contact details, emergency contact, photo, bank details, custom fields, attached files, map position and login are erased; participations, competences, dues and statistics are kept anonymously. Irreversible. |
| Retention | Administration ▸ Configuration ▸ Technique: *anonymiser les anciens membres après (années)* (counted from the end date) and *effacer l'identité des victimes après (années)*. `php artisan ob:gdpr:purge` runs monthly (1st, 03:20); 0 disables each period. |
| Consent | Charter and GDPR notice acceptance (date stored per member, Sécurité ▸ Charte). |
| Access logging | Opening another member's record, exporting data and anonymising are written to the activity log (`personnel.viewed`, `personnel.data_exported`, `personnel.anonymised`). |

## Not covered by the application

- **Encryption at rest** of individual columns is not applied: until the legacy cutover the
  eBrigade schema is shared. Use disk or database encryption (LUKS, MariaDB data-at-rest
  encryption) and encrypted backups (`OB_BACKUP_OFFSITE_DISK`, see
  [backup-and-restore.md](backup-and-restore.md)).
- The legal bases, information notice, DPO contact and breach procedure belong to the
  organisation.
