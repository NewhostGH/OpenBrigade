# Notifications par e-mail

Administration ▸ Notifications (droit 14). Tout e-mail qu'OpenBrigade envoie aux membres
passe par le moteur de notifications, sauf les messages de compte (réinitialisation du mot de passe).

| Onglet | Rôle |
| --- | ------------ |
| Paramètres d'envoi | Interrupteur `mail_allowed` et paramètres SMTP (SMS : [sms.md](sms.md)) |
| Notifications | Une notification par événement : activée ou non, modèle, destinataires |
| Modèles | Modèles HTML (éditeur, balises, aperçu en direct) |
| Mise en page | Couleur de bandeau, logo, en-tête, signature et pied de page communs |
| File d'attente | Tous les e-mails en file : état, contenu, nouvel essai, purge |

## Événements

| Événement | Déclenché quand |
| ----- | ----------- |
| `activite.creee` | Une activité est créée (non masquée) |
| `activite.inscriptions` | Notifier ▸ Ouvrir les inscriptions |
| `activite.validation` / `activite.validation_renfort` | Notifier ▸ Envoyer la validation (activité clôturée) ; le second va aux responsables de renfort |
| `activite.annulation` | Notifier ▸ Envoyer l'annulation (activité annulée) |
| `activite.desinscription` / `activite.absence` | Un participant est retiré / déclaré absent |
| `activite.inscription_salarie` / `_renfort_cloture` / `_exterieure` | Une inscription demande l'attention d'un responsable (anciennes règles) |
| `activite.remplacement` | Un remplacement est demandé, accepté, refusé, approuvé ou rejeté (personne remplacée, remplaçant, responsables, droit 21) |
| `activite.formation_resultats` | Activité ▸ Résultats enregistrés avec des stagiaires reçus (formation initiale, continue ou MAC) |
| `activite.diplomes_a_imprimer` | Idem, pour une formation initiale à une compétence nationale imprimable (droit 48 au niveau national) |
| `renfort.demande` | Une demande de renfort est envoyée à une section |
| `activite.rappel` | `ob:reminders:activities` (tous les jours à 18:00) : participations marquées « rappel la veille » sur un créneau qui commence demain |
| `activite.statistiques_manquantes` | `ob:reminders:activities` : activité principale d'un type avec statistiques, terminée depuis 3 jours, sans aucune saisie |
| `activite.devis` | Un montant de devis est défini ou modifié sur Activité ▸ Facturation (destinataires des notifications comptables, droit 35) |
| `garde.tableau_publie` | Garde ▸ Tableau de garde ▸ Publier, avec « Prévenir par e-mail » cochée : chaque personne de garde reçoit ses créneaux |
| `chat.message` | Un message est publié dans le salon général de Communication ▸ Chat (titulaires du droit 62) |
| `information.publiee` | Tableau d'affichage : une actualité ou une consigne est publiée avec « Prévenir par e-mail » (droit 58 dans la section et ses sous-sections, et l'auteur) |
| `note.soumise` | Un membre soumet une note de frais (valideurs, droits 73/74, dans la section de la note) |
| `note.statut` | Une note de frais est validée, rejetée, remboursée ou annulée (son bénéficiaire) |
| `note.a_rembourser` | Une note de frais est entièrement validée (trésorerie, droit 75) |
| `competence.expiration` | `php artisan ob:reminders:expiry` (tous les jours à 07:00) |

Les messages écrits dans Communication ▸ Écrire un message (droit 43) utilisent la même mise en page et la même
file d'attente (événement `message.libre`, aucune notification à configurer). Leur corps accepte les balises
courantes, par exemple `##destinataire.prenom##`. Limites : 400 destinataires d'e-mail et 200 de SMS ; les SMS
nécessitent le droit 23 et sont consignés dans l'historique des SMS.

Communication ▸ Alerte (droit 43) envoie le même type de message, sans limite de destinataires,
à tous les membres internes actifs d'une section et de ses sous-sections (section d'origine,
appartenance secondaire ou rôle de l'organigramme), avec la possibilité de se limiter aux titulaires d'une compétence
non expirée et/ou aux membres disponibles à une date. Événement de file d'attente : `message.alerte`.

Les notifications d'usine reproduisent les messages d'eBrigade. « Rétablir le paramétrage
d'origine » restaure le modèle et les destinataires d'un événement.

Une nouvelle participation reçoit « rappel la veille » quand le membre détient le droit 72 et ne l'a pas
désactivé ; cela se modifie dans la fenêtre d'édition du participant sur l'activité.
`php artisan ob:reminders:activities --date=Y-m-d` exécute les rappels comme si l'on était à cette date.

## Modèles

- Objet et corps HTML, plus une version texte facultative (générée à partir du HTML si elle est vide).
- Balises, insérées avec le sélecteur de balises :

  | Syntaxe | Effet |
  | ------ | ------ |
  | `##activite.libelle##` | Valeur, avec échappement HTML |
  | `##FOREACH participants## ##participant.nom## ##ENDFOREACH participants##` | Répété pour chaque ligne |
  | `##IF activite.motif## … ##ELSE activite.motif## … ##ENDIF activite.motif##` | Affiché seulement quand la balise (ou la liste) a une valeur |

- Les liens peuvent pointer vers une balise : `href="##activite.lien##"`.
- Le HTML est assaini à l'enregistrement (`symfony/html-sanitizer`) : ni scripts, ni cadres, ni formulaires, ni gestionnaires d'événements.
- Un modèle peut servir à plusieurs notifications ; il ne peut pas être supprimé tant qu'il est utilisé.

## Destinataires

| Type | Qui |
| ---- | --- |
| Selon l'élément | Rôles de l'élément : responsables, participants, personne concernée… et adresses de la section (secrétariat, formation, permanence) |
| Droit | Titulaires d'un droit dans un périmètre de section (section organisatrice, son sous-arbre, la section de la personne…) |
| Rôle de l'organigramme | Titulaires d'un rôle dans un périmètre de section |
| Groupe | Membres d'un groupe global |
| Adresses fixes | N'importe quelle adresse e-mail |

Les destinataires choisis par droit peuvent se désabonner dans Mes préférences ▸ Notifications
(`notification_block`) ; les autres reçoivent toujours le message. Chaque adresse reçoit une seule copie.

## File d'attente des e-mails

- Le rendu a lieu quand l'événement est déclenché ; chaque e-mail est stocké dans `ob_mail_queue` et
  envoyé par la tâche `SendQueuedMail` : le worker de file d'attente doit donc tourner (voir
  [observability.md](observability.md)).
- États : *En attente*, *Envoyé*, *Échec* (erreur conservée sur la ligne). Les e-mails en échec ne sont pas
  relancés automatiquement : utilisez « Renvoyer » ou « Renvoyer les échecs ».
- « Purger » supprime les e-mails envoyés il y a plus de 30 jours.
- Rien n'est mis en file d'attente tant que `mail_allowed` est désactivé.
- Développement : le profil `dev` de compose démarre Mailpit, qui intercepte tous les e-mails (interface web sur
  le port 8025).
