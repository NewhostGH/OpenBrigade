<?php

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

    // ── Écrire un message (legacy mail_create.php) ─────────────────────────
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
    'compose_sms_history' => 'Historique SMS',
    'compose_send' => 'Envoyer',
    'compose_signature' => 'Envoyé par :name.',
    'compose_tags_hint' => '##destinataire.prenom## est remplacé par le prénom de chaque destinataire.',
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
