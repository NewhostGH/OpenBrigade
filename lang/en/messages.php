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

// Messages and labels written by the controllers and services (flash messages, errors, labels).
return [
    'account' => [
        'auto_send_to' => 'Sent automatically to :email',
        'syndicat' => 'of the union',
        'association' => 'of the association',
        'adherents' => ' and members ',
        'centre_incendie_secours' => 'of the fire and rescue station',
    ],

    'admin' => [
        'nom' => 'Last name',
        'simulated_incident' => 'Incident simulated from the observability diagnostic - :time',
        'connection_ok' => 'Connected (HTTP :status).',
        'http_response' => 'HTTP response :status.',
        'entree_test_generee_manuellement' => 'Test entry generated manually.',
        'domaine_ldap_cree' => 'LDAP domain created.',
        'prenom' => 'First name',
        'domaine_mis_jour' => 'Domain updated.',
        'domaine_ldap_supprime' => 'LDAP domain deleted.',
        'connexion_reussie' => 'Connected.',
        'correspondance_ajoutee' => 'Mapping added.',
        'correspondance_supprimee' => 'Mapping deleted.',
        'regle_ou_ajoutee' => 'OU rule added.',
        'regle_supprimee' => 'Rule deleted.',
        'avance' => 'Advanced',
        'parametre_mis_jour' => 'Setting updated.',
        'image_mise_jour' => 'Image updated.',
        'image_supprimee' => 'Image deleted.',
        'politique_creee' => 'Policy created.',
        'politique_mise_jour' => 'Policy updated.',
        'politique_par_defaut_ne_peut' => 'The default policy cannot be deleted.',
        'politique_supprimee' => 'Policy deleted.',
    ],

    'backup' => [
        'database_sql_absent_archive' => 'database.sql is missing from the archive.',
        'base_test_invalide_drill_database' => 'Invalid test database (drill_database).',
        'run_failed' => 'Backup failed: :error',
        'created' => 'Backup created: :file',
        'deleted' => 'File deleted: :file',
        'restore_failed' => 'Restore failed: :error',
        'restored' => 'Database restored from: :file',
        'archive_failed' => 'Could not create the archive :path.',
        'offsite_failed' => 'Offsite copy failed: :error',
        'drill_failed' => 'Restore of :file failed: :error',
        'drill_empty' => 'Restoring :file produced no tables.',
        'drill_ok' => 'Backup :file restored (:tables tables).',
        'drill_error' => 'Error during the restore test: :error',
        'preferences_sauvegarde_mises_jour' => 'Backup preferences updated.',
        'aucune_sauvegarde_verifier' => 'No backup to check.',
    ],

    'document_acl' => [
        'selectionnez_beneficiaire' => 'Select a recipient.',
        'autorisation_enregistree' => 'Permission saved.',
        'autorisation_supprimee' => 'Permission deleted.',
    ],

    'document' => [
        'nom_dossier_invalide' => 'Invalid folder name.',
        'folder_created' => 'Folder “:name” created.',
        'document_ajoute' => 'Document(s) added.',
        'document_mis_jour' => 'Document updated.',
        'document_supprime' => 'Document deleted.',
        'bibliotheque' => 'Library',
        'dossier_porte_deja_nom_ici' => 'A folder with this name already exists here.',
        'dossier_renomme' => 'Folder renamed.',
        'dossier_non_vide_videz_avant' => 'Folder not empty: empty it before deleting it.',
        'dossier_supprime' => 'Folder deleted.',
        'supprimer_dossier_il_doit_etre' => 'Delete this folder? It must be empty.',
        'button_type_button_class_btn' => ' <button type="button" class="btn btn-sm btn-outline-primary py-0 px-1" title="Preview"',
        'span_class_text_muted_title' => '<span class="text-muted" title="Restricted access"><i class="fas fa-lock fa-xs"></i></span>',
        'supprimer_definitivement_document' => 'Permanently delete this document?',
    ],

    'document_type' => [
        'type_cree' => 'Type created.',
        'type_mis_jour' => 'Type updated.',
        'type_utilise_par_documents_ou' => 'This type is used by documents or folders: it cannot be deleted.',
        'type_supprime' => 'Type deleted.',
    ],

    'duty_type' => [
        'in_use' => '{1} This duty type is used by one duty and cannot be deleted.|[2,*] This duty type is used by :count duties and cannot be deleted.',
        'type_garde_cree' => 'Duty type created.',
        'type_garde_mis_jour' => 'Duty type updated.',
        'type_garde_supprime' => 'Duty type deleted.',
    ],

    'equipment' => [
        'materiel' => 'Equipment',
    ],

    'event' => [
        'team' => 'Team',
        'nom' => 'Last name',
        'total_participants' => 'Total participants',
        'activites' => 'Activities',
        'evenements' => 'Activities',
        'prenom' => 'First name',
        'modele' => 'Model',
        'vehicules' => 'Vehicles',
        'choisir_option' => 'Choose an option',
    ],

    'feature' => [
        'operations' => 'Operations',
        'geographie' => 'Geography',
        'systeme' => 'System',
        'fonctionnalite_mise_jour' => 'Feature updated.',
    ],

    'financial_report' => [
        'entry' => 'Entry',
        'debit' => 'Debit',
        'credit' => 'Credit',
    ],

    'geolocation' => [
        'position_gps_mise_jour' => 'GPS position updated.',
    ],

    'maintenance' => [
        'desactive' => 'Disabled',
        'active' => 'Enabled',
    ],

    'organization' => [
        'section_creee' => 'Section created.',
        'section_mise_jour' => 'Section updated.',
        'section_racine_organisation_ne_peut' => 'The organization’s root section cannot be deleted.',
        'section_sous_sections_deplacez_abord' => 'This section has subsections. Move them first.',
        'section_contient_membres_reaffectez_abord' => 'This section contains members. Reassign them first.',
        'section_supprimee' => 'Section deleted.',
        'personnalisation_enregistree' => 'Customization saved.',
        'rib_enregistre' => 'Bank details saved.',
        'section_parente_selectionnee_existe_pas' => 'The selected parent section does not exist.',
        'section_parente_ne_peut_pas' => 'The parent section cannot be the section itself or one of its subsections.',
    ],

    'permission' => [
        'statut' => 'Status',
        'nom' => 'Last name',
        'created' => '“:name” created.',
        'groupe_reserve_ne_peut_pas' => 'This group is reserved and cannot be edited.',
        'permission_mise_jour' => 'Permission updated.',
        'derogation_mise_jour' => 'Override updated.',
        'fonctionnalite_refusee_par_section_parente' => 'This feature is denied by a parent section.',
        'plafond_mis_jour' => 'Ceiling updated.',
        'group_systeme_protege' => 'Protected system group.',
        'mis_jour' => 'Updated.',
        'affecte_personnel_suppression_impossible' => 'Assigned to staff: it cannot be deleted.',
        'supprime' => 'Deleted.',
        'prenom' => 'First name',
        'telephone' => 'Phone',
        'section_role' => 'Role section',
    ],

    'personnel' => [
        'diploma_no' => 'Diploma no.',
        'total_km' => 'Total km',
        'date_retour' => 'Return date',
        'nom' => 'Last name',
        'type_formation' => 'Training type',
        'competences' => 'Skills',
        'identifiants_contact_mis_jour' => 'Contact details updated.',
        'donnees_salarie_mises_jour' => 'Employee data updated.',
        'competence_deja_enregistree_pour_membre' => 'This skill is already recorded for this member.',
        'competence_supprimee' => 'Skill deleted.',
        'cotisation_enregistree' => 'Dues saved.',
        'dues_mise_jour' => 'Dues updated.',
        'cotisation_supprimee' => 'Dues deleted.',
        'formation_enregistree' => 'Training saved.',
        'formation_mise_jour' => 'Training updated.',
        'formation_supprimee' => 'Training deleted.',
        'delivre_par' => 'Issued by',
        'aucune_personne_selectionnee' => 'No one selected.',
        'prenom_nom_adresse_messagerie_r' => 'First name,Last name,Email address\\r\\n',
        'nature_deplacement' => 'Purpose of travel',
        'prenom' => 'First name',
        'lieu_depart' => 'Departure place',
        'lieu_reunion' => 'Meeting place',
        'date_depart' => 'Departure date',
        'heure_depart' => 'Departure time',
        'personnel_cree_avec_succes' => 'Staff member created.',
        'fiche_personnel_mise_jour' => 'Staff record updated.',
        'impossible_fusionner_fiche_avec_elle' => 'A record cannot be merged with itself.',
        'fusion_effectuee_avec_succes' => 'Merge completed.',
        'dotation_mise_jour' => 'Allocation updated.',
        'bloque' => 'Blocked',
        'archive' => 'Archived',
    ],

    'photo' => [
        'added' => '{1} One photo added.|[2,*] :count photos added.',
        'deleted' => '{0} No photos deleted.|{1} One photo deleted.|[2,*] :count photos deleted.',
        'albums_imported' => 'Albums created: :albums; photos imported: :photos.',
        'imported_from_library' => '{1} One photo imported from the library.|[2,*] :count photos imported from the library.',
        'album_cree' => 'Album created.',
        'album_mis_jour' => 'Album updated.',
        'album_supprime' => 'Album deleted.',
        'legende_enregistree' => 'Caption saved.',
        'photo_supprimee' => 'Photo deleted.',
        'couverture_mise_jour' => 'Cover updated.',
        'aucun_fichier_importe_fichiers_introuvables' => 'No files imported (files not found or format not supported).',
    ],

    'reference' => [
        'category_has_grades' => '{1} This category contains one rank and cannot be deleted.|[2,*] This category contains :count ranks and cannot be deleted.',
        'icon_updated' => 'Icon updated for :grade.',
        'icon_deleted' => 'Icon deleted for :grade.',
        'identifier_in_use' => '{1} This identifier is filled in by one member and cannot be deleted.|[2,*] This identifier is filled in by :count members and cannot be deleted.',
        'type_evenement_cree' => 'Activity type created.',
        'type_evenement_mis_jour' => 'Activity type updated.',
        'type_utilise_par_activites_ne' => 'This type is used by activities and cannot be deleted.',
        'type_evenement_supprime' => 'Activity type deleted.',
        'fonction_ajoutee' => 'Role added.',
        'fonction_mise_jour' => 'Role updated.',
        'fonction_supprimee' => 'Role deleted.',
        'type_materiel_cree' => 'Equipment type created.',
        'type_materiel_mis_jour' => 'Equipment type updated.',
        'type_utilise_ne_peut_pas' => 'This type is in use and cannot be deleted.',
        'type_materiel_supprime' => 'Equipment type deleted.',
        'type_consommable_cree' => 'Consumable type created.',
        'type_consommable_mis_jour' => 'Consumable type updated.',
        'type_consommable_supprime' => 'Consumable type deleted.',
        'categorie_creee' => 'Category created.',
        'categorie_mise_jour' => 'Category updated.',
        'categorie_utilisee_par_types_consommable' => 'This category is used by consumable types and cannot be deleted.',
        'categorie_supprimee' => 'Category deleted.',
        'type_vehicule_cree' => 'Vehicle type created.',
        'type_vehicule_mis_jour' => 'Vehicle type updated.',
        'type_utilise_par_vehicules_ne' => 'This type is used by vehicles and cannot be deleted.',
        'type_vehicule_supprime' => 'Vehicle type deleted.',
        'fonction_vehicule_creee' => 'Vehicle role created.',
        'fonction_vehicule_mise_jour' => 'Vehicle role updated.',
        'fonction_vehicule_supprimee' => 'Vehicle role deleted.',
        'categorie_grade_creee' => 'Rank category created.',
        'type_competence_cree' => 'Skill type created.',
        'type_competence_mis_jour' => 'Skill type updated.',
        'type_contient_competences_ne_peut' => 'This type contains skills and cannot be deleted.',
        'type_competence_supprime' => 'Skill type deleted.',
        'competence_creee' => 'Skill created.',
        'competence_mise_jour' => 'Skill updated.',
        'competence_utilisee_ne_peut_pas' => 'This skill is in use and cannot be deleted.',
        'competence_supprimee' => 'Skill deleted.',
        'identifiant_contact_cree' => 'Contact identifier created.',
        'identifiant_contact_mis_jour' => 'Contact identifier updated.',
        'identifiant_contact_supprime' => 'Contact identifier deleted.',
        'hierarchie_competences_creee' => 'Skill hierarchy created.',
        'hierarchie_competences_mise_jour' => 'Skill hierarchy updated.',
        'hierarchie_competences_supprimee' => 'Skill hierarchy deleted.',
        'competence_ajoutee_hierarchie' => 'Skill added to the hierarchy.',
        'competence_retiree_hierarchie' => 'Skill removed from the hierarchy.',
    ],

    'vehicle' => [
        'vehicules' => 'Vehicles',
        'vehicule_cree_avec_succes' => 'Vehicle created.',
        'vehicule_mis_jour' => 'Vehicle updated.',
        'vehicule_supprime' => 'Vehicle deleted.',
        'materiel_pas_disponible' => 'This equipment is not available.',
        'materiel_embarque' => 'Equipment loaded.',
        'materiel_debarque' => 'Equipment unloaded.',
    ],

    'ensure_user_is_active' => [
        'compte_pas_droit_se_connecter' => 'This account is not allowed to sign in.',
    ],

    'store_document' => [
        'type_fichier_non_autorise' => 'File type not allowed.',
    ],

    'ob_document_acl' => [
        'telechargement' => 'Download',
        'controle_total' => 'Full control',
    ],

    'dashboard' => [
        'insurance' => 'Insurance',
        'to_do' => 'To do',
        'to_approve' => 'To approve',
        'to_accept' => 'To accept',
        'consommables' => 'Consumables',
        'nom_contact_urgence' => 'Emergency contact last name',
        'lieu_naissance' => 'Place of birth',
        'date_naissance' => 'Date of birth',
        'deuxieme_prenom' => 'Middle name',
        'telephone' => 'Phone',
        'departement_naissance' => 'Department of birth',
        'prenom_contact_urgence' => 'Emergency contact first name',
        'telephone_contact_urgence' => 'Emergency contact phone',
        'apres_demain' => 'Day after tomorrow',
        'vehicules_indisponibles' => 'Unavailable vehicles',
        'perimees' => 'Expired',
        'bientot_perimees' => 'Expiring soon',
        'perimes' => 'Expired',
        'controles_techniques' => 'Technical inspections',
        'bientot_perimes' => 'Expiring soon',
        'titres_acces' => 'Access passes',
        'revisions' => 'Services',
        'dessous_seuil' => 'Below threshold',
    ],

    'organisation_setup' => [
        'sans_preconfiguration' => 'No preset',
    ],

    'personnel_export' => [
        'ne' => 'Born',
        'born_in' => 'in :place',
        'nationality' => 'Nationality: :country',
        'phone' => 'Phone: :phone',
        'nee' => 'Born',
        'born_on' => ' on :date',
        'medailles_recompenses' => 'Medals and awards',
    ],

    'require_permission' => [
        'denied' => 'Permission denied (no. :id).',
    ],

    'convention' => [
        'phone' => '(phone :phone)',
    ],

    'event_feed' => [
        'public_calendar' => ':name – public calendar',
        'organised_by' => 'Organized by:',
    ],

    'consumable' => [
        'consommables' => 'Consumables',
    ],

    'expense_note' => [
        'notes_frais' => 'Expense reports',
    ],

    'replacement' => [
        'remplacements' => 'Replacements',
    ],

    'repos' => [
        'demi_repos_nuit' => 'Half night rest',
        'demi_repos_jour' => 'Half day rest',
    ],
];
