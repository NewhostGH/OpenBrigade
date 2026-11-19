<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Tableau d'affichage (Messages)
    |--------------------------------------------------------------------------
    */

    'title' => 'Messages',
    'page_title' => "Tableau d'affichage",
    'breadcrumb' => "Tableau d'affichage",

    // Onglets de catégorie
    'tab_consigne' => 'Consignes',
    'tab_amicale' => 'Actualités',
    'tab_all' => 'Tous',

    // Actions
    'new_message' => 'Nouveau message',

    // États vides / fallback
    'empty' => 'Aucun message.',
    'no_subject' => '(sans objet)',

    // ── Écriture (legacy message.php) ───────────────────────────────────────
    'board_new_consigne' => 'Nouvelle consigne',
    'board_new_amicale' => 'Nouvelle actualité',
    'board_edit' => 'Modifier le message',
    'board_kind' => 'Catégorie',
    'board_kind_consigne' => 'Consigne',
    'board_kind_amicale' => 'Actualité',
    'board_section' => 'Section (et sous-sections)',
    'board_title' => 'Titre',
    'board_text' => 'Texte',
    'board_duration' => 'Affichage pendant',
    'board_duration_days' => 'jours (0 = sans limite)',
    'board_type' => 'Type',
    'board_file' => 'Pièce jointe',
    'board_file_current' => 'Pièce jointe actuelle : :name',
    'board_file_remove' => 'Retirer la pièce jointe',
    'board_notify' => 'Prévenir par e-mail les membres concernés',
    'board_notify_hint' => 'Envoyé aux membres ayant la permission « Notifications messages » dans la section et ses sous-sections.',
    'board_saved' => 'Message enregistré.',
    'board_deleted' => 'Message supprimé.',
    'board_delete_confirm' => 'Supprimer le message « :title » ?',
    'board_expired' => 'Expiré',
    'board_urgent' => 'Urgent',
    'board_show_expired' => 'Messages expirés',
    'board_until' => "jusqu'au :date",
    'board_attachment' => 'Pièce jointe',
    'board_no_section' => 'Vous ne pouvez écrire ce type de message dans aucune section.',

    // ── Écrire un message (legacy mail_create.php) ─────────────────────────
    'compose_chapter_to' => 'Destinataires et canal',
    'compose_chapter_content' => 'Rédaction',
    'compose_tags' => 'Balises',
    'alert_kicker' => 'Diffusion d\'urgence',
    'compose_title' => 'Écrire un message',
    'compose_recipients' => 'Destinataires',
    'compose_search' => 'Tapez les premières lettres d\'un nom…',
    'compose_no_result' => 'Aucun membre trouvé.',
    'compose_no_email' => 'pas d\'e-mail',
    'compose_no_phone' => 'pas de mobile',
    'compose_count' => '{0} Aucun destinataire|{1} 1 destinataire|[2,*] :count destinataires',
    'compose_clear' => 'Tout retirer',
    'compose_mode' => 'Envoyer par',
    'compose_mode_mail' => 'E-mail',
    'compose_mode_sms' => 'SMS',
    'compose_subject' => 'Objet',
    'compose_body' => 'Message',
    'compose_sms_text' => 'Texte du SMS',
    'compose_sms_chars' => 'caractères',
    'compose_sms_cost' => 'L\'envoi de SMS a un coût.',
    'compose_send' => 'Envoyer',
    'compose_signature' => 'Envoyé par :name.',
    'compose_mail_disabled' => 'L\'envoi d\'e-mails est désactivé dans Administration ▸ Notifications.',
    'compose_limits' => 'Au plus :mail destinataires par e-mail et :sms par SMS.',
    'compose_confirm_mail' => 'Vous allez envoyer un e-mail à :count personnes. Continuer ?',
    'compose_confirm_sms' => 'Vous allez envoyer un SMS à :count personnes. L\'envoi de SMS a un coût. Continuer ?',
    'compose_too_many' => 'Trop de destinataires : :max au maximum.',
    'compose_empty' => 'Ajoutez au moins un destinataire.',
    'compose_mail_sent' => '{0} Aucun e-mail envoyé.|{1} E-mail envoyé à 1 personne.|[2,*] E-mail envoyé à :count personnes.',
    'compose_sms_sent' => '{0} Aucun SMS envoyé.|{1} SMS envoyé à 1 personne.|[2,*] SMS envoyé à :count personnes.',
    'compose_skipped' => '{1} 1 destinataire sans coordonnée a été ignoré.|[2,*] :count destinataires sans coordonnée ont été ignorés.',
    'compose_write_participants' => 'Écrire aux participants',
    'compose_write_member' => 'Envoyer un message',

    // ── Alerte (legacy alerte_create.php) ──────────────────────────────────
    'alert_title' => 'Alerte',
    'alert_hint' => 'Envoie un message à tous les membres d\'une section et de ses sous-sections, sans limite de nombre.',
    'alert_section' => 'Section (et sous-sections)',
    'alert_competence' => 'Compétence',
    'alert_competence_all' => 'Toutes',
    'alert_competence_hint' => 'Seules les compétences non expirées sont prises en compte.',
    'alert_date' => 'Disponibles le',
    'alert_date_all' => 'Disponibles ou non',
    'alert_count' => '{0} Aucun destinataire|{1} 1 destinataire|[2,*] :count destinataires',
    'alert_nobody' => 'Aucun membre ne correspond à ces critères.',
];
