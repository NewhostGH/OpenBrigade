# Données personnelles (RGPD)

Ce qu'OpenBrigade conserve, les outils mis à disposition du responsable de traitement
(l'organisation) et ce qui reste à la charge de l'organisation. Ce fichier est la référence du
sujet ; il figure dans l'[index de la documentation](../README.md).

## Registre des traitements (modèle)

Renseignez le responsable de traitement, le DPO et les bases légales de votre organisation ; les
catégories ci-dessous correspondent à ce que l'application stocke.

| Traitement | Données | Qui les voit | Conservation dans OpenBrigade |
| --- | --- | --- | --- |
| Gestion des membres | Identité, date et lieu de naissance, coordonnées, contact d'urgence, photo, grade, statut, sections, champs personnalisés | Membres ayant le droit 2 (données personnelles) dans la section du membre ; le membre | Jusqu'à l'anonymisation (manuelle ou à l'échéance de conservation) |
| Compétences et formation | Compétences, dates d'expiration, dossiers de formation, diplômes | Droit 56 et le membre | Comme les données du membre |
| Activités et garde | Inscriptions, participations, fonctions, heures, disponibilités, absences | Responsables d'activité (15), responsables de garde (5, 6), le membre | Conservées pour les statistiques ; l'identité est supprimée quand le membre est anonymisé |
| Cotisations et notes de frais | Paiements, coordonnées bancaires (IBAN), notes de frais et justificatifs | Droits de trésorerie (53, 73-75), le membre | Comme les données du membre ; coordonnées bancaires supprimées à l'anonymisation |
| Victimes (DPS) | Initiales (noms complets seulement si *store_confidential_data* est activé), âge, sexe, nationalité, état, soins, transport, bilan PSE/PSSP | Responsables d'activité (15), chefs, opérateurs du PC | Identité supprimée après la durée de conservation des victimes |
| Géolocalisation | Position du domicile (si le géocodage est activé), position GPS partagée | Droit 76 / droits de géolocalisation | Supprimées à l'anonymisation |
| Journaux de sécurité | Connexions (IP, navigateur), audit des actions, qui a ouvert la fiche d'un membre | Administrateurs (14) | Durée de conservation de `ob:logs:prune` (Administration ▸ Monitoring) |

## Outils

| Droit | Où |
| --- | --- |
| Accès / portabilité | *Mon compte ▸ Charte* ▸ **Télécharger mes données** (JSON) ; pour une demande reçue par l'organisation : page du membre ▸ bouton d'export (droit 2) |
| Effacement | Page d'un **ancien** membre ▸ **Anonymiser** (droit 2 dans la section du membre). L'identité, les coordonnées, le contact d'urgence, la photo, les coordonnées bancaires, les champs personnalisés, les fichiers joints, la position sur la carte et l'identifiant de connexion sont effacés ; les participations, compétences, cotisations et statistiques sont conservées de façon anonyme. Irréversible. |
| Conservation | Administration ▸ Options ▸ Technique : *anonymiser les anciens membres après (années)* (compté depuis la date de fin) et *effacer l'identité des victimes après (années)*. `php artisan ob:gdpr:purge` s'exécute chaque mois (le 1er, à 03:20) ; 0 désactive chaque durée. |
| Consentement | Acceptation de la charte et de la notice RGPD (date enregistrée pour chaque membre, Sécurité ▸ Charte). |
| Traçabilité des accès | L'ouverture de la fiche d'un autre membre, l'export de données et l'anonymisation sont écrits dans le journal d'activité (`personnel.viewed`, `personnel.data_exported`, `personnel.anonymised`). |

## Hors du périmètre de l'application

- Le **chiffrement au repos** des colonnes individuelles n'est pas appliqué. Utilisez le
  chiffrement du disque ou de la base de données (LUKS, chiffrement des données au repos de
  MariaDB) et des sauvegardes chiffrées (`OB_BACKUP_OFFSITE_DISK`, voir
  [backup-and-restore.md](backup-and-restore.md)).
- Les bases légales, la notice d'information, le contact du DPO et la procédure en cas de
  violation de données relèvent de l'organisation.
