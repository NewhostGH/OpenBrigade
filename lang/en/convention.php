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

// Agreements and document templates (#14, legacy pdf_document.php modes 6 and 26).

return [
    'title' => 'Agreement',
    'button' => 'Agreement',
    'intro' => 'The text is filled in from the “:template” template and the activity details. You can adapt it before printing. Your changes are kept for this activity.',
    'from_template' => 'Text taken from the template. It follows changes to the activity until you save it.',
    'saved_copy' => 'Text adapted for this activity on :date. Changes to the activity are no longer carried over.',
    'save' => 'Save text',
    'saved' => 'Agreement text saved.',
    'reset' => 'Revert to template',
    'reset_confirm' => 'Replace the text with the template, filled in with the current activity details?',
    'reset_done' => 'The text follows the template again.',
    'pdf' => 'PDF',
    'pdf_signed' => 'Signed PDF',
    'pdf_signed_hint' => 'With the section signature image.',
    'generating' => 'Generating…',
    'error' => 'The PDF could not be generated.',
    'page_break_hint' => 'A horizontal line starts a new page. ##signature## marks where the section signature goes in the signed PDF.',
    'client_fallback' => 'the organizer',
    'edit_activity' => 'Edit activity',
    'missing_client' => 'No client is chosen for this activity. Set it in “Edit activity”.',

    // Administration ▸ Document templates
    'templates' => [
        'title' => 'Document templates',
        'tab_lists' => 'Lists',
        'tab_conventions' => 'Document templates',
        'intro' => 'Texts of the documents printed from activities and member records. The ##…## tags are replaced by the activity or member details.',
        'col_name' => 'Template',
        'col_updated' => 'Edited on',
        'edit' => 'Edit',
        'name' => 'Name',
        'body' => 'Text',
        'saved' => 'Template saved.',
        'reset' => 'Restore the original text',
        'reset_confirm' => 'Replace this template with the original OpenBrigade text?',
        'reset_done' => 'Original text restored.',
        'used_for' => [
            'convention_dps' => 'Activities whose type prints an agreement, except training courses.',
            'convention_formation' => 'Training courses whose type prints an agreement.',
            'courrier_nouvel_adherent' => 'Welcome letter printed from a member record (Dues).',
        ],
    ],

    'member_letter' => [
        'title' => 'Letter to the new member',
        'button' => 'Welcome letter',
        'button_hint' => 'Letter to the new member, based on the administration template, on the section letterhead.',
    ],

    'tags_title' => 'Tags',
    'tags_hint' => 'Click a tag to insert it at the cursor.',
    'tags_lists' => 'Lists',
    'tags_condition_hint' => '##IF tag## … ##ELSE tag## … ##ENDIF tag## shows a text only if the tag is filled in.',
    'tag' => [
        'activite.libelle' => 'Activity', 'activite.type' => 'Activity type', 'activite.dates' => 'Dates and times',
        'activite.duree' => 'Duration (h)', 'activite.lieu' => 'Place', 'activite.adresse' => 'Address', 'activite.convention' => 'Agreement no.',
        'activite.responsable' => 'Manager', 'activite.responsable_tel' => 'Manager phone', 'activite.contact' => 'On-site contact',
        'activite.nb_intervenants' => 'Responders', 'activite.nb_vpsp' => 'VPSP', 'activite.nb_autres_vehicules' => 'Other vehicles',
        'activite.moyens_installation' => 'Setup resources', 'activite.clauses' => 'Special clauses', 'activite.clauses2' => 'Clauses (continued)',
        'activite.repas' => 'Meals provided', 'activite.transport' => 'Transport provided', 'activite.tarif' => 'Price per person',
        'client.nom' => 'Client', 'client.adresse' => 'Client address', 'client.code_postal' => 'Client postal code', 'client.ville' => 'Client city',
        'client.telephone' => 'Client phone', 'client.email' => 'Client email', 'client.representant' => 'Client representative',
        'section.nom' => 'Section', 'section.code' => 'Section code', 'section.adresse' => 'Section address',
        'section.code_postal' => 'Section postal code', 'section.ville' => 'Section city', 'section.telephone' => 'Section phone',
        'section.email' => 'Section email', 'section.responsable' => 'Section manager', 'section.responsable_titre' => 'Manager’s title',
        'devis.montant' => 'Quote amount', 'formation.type' => 'Training type', 'formation.nb_stagiaires' => 'Number of trainees', 'formation.stagiaires' => 'List of trainees', 'formation.formateurs' => 'List of trainers',
        'formation.total' => 'Training total', 'date.jour' => 'Today’s date', 'signature' => 'Signature', 'personne.nom' => 'Name',
        'membre.civilite' => 'Title', 'membre.nom' => 'Member last name', 'membre.prenom' => 'Member first name', 'membre.adresse' => 'Member address',
        'membre.code_postal' => 'Member postal code', 'membre.ville' => 'Member city', 'membre.identifiant' => 'Sign-in ID',
        'membre.date_adhesion' => 'Membership date', 'cotisation.montant' => 'Annual dues', 'cotisation.mensualite' => 'Monthly dues',
        'cotisation.mode' => 'Payment method', 'cotisation.prelevement' => 'Pays by direct debit (for ##IF##)',
        'organisation.nom' => 'Organization name', 'application.url' => 'Application address',
        // Diplomas (#118): the fields of diplome_param as tags.
        'stagiaire.prenom_nom' => 'First name LAST NAME', 'stagiaire.prenom_nom_maj' => 'FIRST NAME LAST NAME', 'stagiaire.prenom_nom_min' => 'First name Last name',
        'stagiaire.civilite_nom' => 'Title First name LAST NAME', 'stagiaire.date_naissance' => 'Date of birth', 'stagiaire.lieu_naissance' => 'Place of birth',
        'diplome.date' => 'Diploma date', 'diplome.numero' => 'Diploma no.', 'diplome.annee_numero' => 'Diploma year and no.',
        'formation.debut' => 'Course start', 'formation.fin' => 'Course end', 'formation.periode' => 'Training period',
        'formation.lieu' => 'Training place', 'formation.formateurs' => 'Trainers', 'organisateur.nom' => 'Organizer',
        'organisateur.ville' => 'Organizer city', 'activite.numero' => 'Activity number', 'president.nom' => 'National president',
    ],
    'list' => ['stagiaires' => 'Trainees', 'formateurs' => 'Trainers'],
];
