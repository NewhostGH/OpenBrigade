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
        'auto_send_to' => 'Envoi automatique à :email',
        'syndicat' => 'du syndicat',
        'association' => 'de l’association',
        'adherents' => ' et des adhérents ',
        'centre_incendie_secours' => 'du centre d\'incendie et de secours',
    ],

    'admin' => [
        'nom' => 'Nom',
        'simulated_incident' => 'Incident simulé depuis le diagnostic d’observabilité - :time',
        'connection_ok' => 'Connexion réussie (HTTP :status).',
        'http_response' => 'Réponse HTTP :status.',
        'entree_test_generee_manuellement' => 'Entrée de test générée manuellement.',
        'domaine_ldap_cree' => 'Domaine LDAP créé.',
        'prenom' => 'Prénom',
        'domaine_mis_jour' => 'Domaine mis à jour.',
        'domaine_ldap_supprime' => 'Domaine LDAP supprimé.',
        'connexion_reussie' => 'Connexion réussie.',
        'correspondance_ajoutee' => 'Correspondance ajoutée.',
        'correspondance_supprimee' => 'Correspondance supprimée.',
        'regle_ou_ajoutee' => 'Règle OU ajoutée.',
        'regle_supprimee' => 'Règle supprimée.',
        'avance' => 'Avancé',
        'parametre_mis_jour' => 'Paramètre mis à jour.',
        'image_mise_jour' => 'Image mise à jour.',
        'image_supprimee' => 'Image supprimée.',
        'politique_creee' => 'Politique créée.',
        'politique_mise_jour' => 'Politique mise à jour.',
        'politique_par_defaut_ne_peut' => 'La politique par défaut ne peut pas être supprimée.',
        'politique_supprimee' => 'Politique supprimée.',
    ],

    'backup' => [
        'database_sql_absent_archive' => 'database.sql absent de l\'archive.',
        'base_test_invalide_drill_database' => 'Base de test invalide (drill_database).',
        'run_failed' => 'Échec de la sauvegarde : :error',
        'created' => 'Sauvegarde créée : :file',
        'deleted' => 'Fichier supprimé : :file',
        'restore_failed' => 'Échec de la restauration : :error',
        'restored' => 'Base restaurée depuis : :file',
        'archive_failed' => 'Impossible de créer l’archive :path.',
        'offsite_failed' => 'Copie hors site échouée : :error',
        'drill_failed' => 'Échec de la restauration de :file : :error',
        'drill_empty' => 'La restauration de :file n’a produit aucune table.',
        'drill_ok' => 'Sauvegarde :file restaurée (:tables tables).',
        'drill_error' => 'Erreur pendant le test de restauration : :error',
        'preferences_sauvegarde_mises_jour' => 'Préférences de sauvegarde mises à jour.',
        'aucune_sauvegarde_verifier' => 'Aucune sauvegarde à vérifier.',
    ],

    'document_acl' => [
        'selectionnez_beneficiaire' => 'Sélectionnez un bénéficiaire.',
        'autorisation_enregistree' => 'Autorisation enregistrée.',
        'autorisation_supprimee' => 'Autorisation supprimée.',
    ],

    'document' => [
        'nom_dossier_invalide' => 'Nom de dossier invalide.',
        'folder_created' => 'Dossier « :name » créé.',
        'document_ajoute' => 'Document(s) ajouté(s).',
        'document_mis_jour' => 'Document mis à jour.',
        'document_supprime' => 'Document supprimé.',
        'bibliotheque' => 'Bibliothèque',
        'dossier_porte_deja_nom_ici' => 'Un dossier porte déjà ce nom ici.',
        'dossier_renomme' => 'Dossier renommé.',
        'dossier_non_vide_videz_avant' => 'Dossier non vide : videz-le avant de le supprimer.',
        'dossier_supprime' => 'Dossier supprimé.',
        'supprimer_dossier_il_doit_etre' => 'Supprimer ce dossier ? Il doit être vide.',
        'button_type_button_class_btn' => ' <button type="button" class="btn btn-sm btn-outline-primary py-0 px-1" title="Aperçu"',
        'span_class_text_muted_title' => '<span class="text-muted" title="Accès restreint"><i class="fas fa-lock fa-xs"></i></span>',
        'supprimer_definitivement_document' => 'Supprimer définitivement ce document ?',
    ],

    'document_type' => [
        'type_cree' => 'Type créé.',
        'type_mis_jour' => 'Type mis à jour.',
        'type_utilise_par_documents_ou' => 'Ce type est utilisé par des documents ou dossiers : suppression impossible.',
        'type_supprime' => 'Type supprimé.',
    ],

    'duty_type' => [
        'in_use' => '{1} Ce type de garde est utilisé par une garde et ne peut pas être supprimé.|[2,*] Ce type de garde est utilisé par :count gardes et ne peut pas être supprimé.',
        'type_garde_cree' => 'Type de garde créé.',
        'type_garde_mis_jour' => 'Type de garde mis à jour.',
        'type_garde_supprime' => 'Type de garde supprimé.',
    ],

    'equipment' => [
        'materiel' => 'Matériel',
    ],

    'event' => [
        'team' => 'Équipe',
        'nom' => 'Nom',
        'total_participants' => 'Total participants',
        'activites' => 'Activités',
        'evenements' => 'Événements',
        'prenom' => 'Prénom',
        'modele' => 'Modèle',
        'vehicules' => 'Véhicules',
        'choisir_option' => 'Choisir une option',
    ],

    'feature' => [
        'operations' => 'Opérations',
        'geographie' => 'Géographie',
        'systeme' => 'Système',
        'fonctionnalite_mise_jour' => 'Fonctionnalité mise à jour.',
    ],

    'financial_report' => [
        'entry' => 'Écriture',
        'debit' => 'Débit',
        'credit' => 'Crédit',
    ],

    'geolocation' => [
        'position_gps_mise_jour' => 'Position GPS mise à jour.',
    ],

    'maintenance' => [
        'desactive' => 'Désactivé',
        'active' => 'Activé',
    ],

    'organization' => [
        'section_creee' => 'Section créée.',
        'section_mise_jour' => 'Section mise à jour.',
        'section_racine_organisation_ne_peut' => 'La section racine de l\'organisation ne peut pas être supprimée.',
        'section_sous_sections_deplacez_abord' => 'Cette section a des sous-sections. Déplacez-les d\'abord.',
        'section_contient_membres_reaffectez_abord' => 'Cette section contient des membres. Réaffectez-les d\'abord.',
        'section_supprimee' => 'Section supprimée.',
        'personnalisation_enregistree' => 'Personnalisation enregistrée.',
        'rib_enregistre' => 'RIB enregistré.',
        'section_parente_selectionnee_existe_pas' => 'La section parente sélectionnée n\'existe pas.',
        'section_parente_ne_peut_pas' => 'La section parente ne peut pas être la section elle-même ni l\'une de ses sous-sections.',
    ],

    'permission' => [
        'statut' => 'Statut',
        'nom' => 'Nom',
        'created' => '« :name » créé.',
        'groupe_reserve_ne_peut_pas' => 'Ce groupe est réservé et ne peut pas être modifié.',
        'permission_mise_jour' => 'Permission mise à jour.',
        'derogation_mise_jour' => 'Dérogation mise à jour.',
        'fonctionnalite_refusee_par_section_parente' => 'Cette fonctionnalité est refusée par une section parente.',
        'plafond_mis_jour' => 'Plafond mis à jour.',
        'group_systeme_protege' => 'Group système protégé.',
        'mis_jour' => 'Mis à jour.',
        'affecte_personnel_suppression_impossible' => 'Affecté à du personnel : suppression impossible.',
        'supprime' => 'Supprimé.',
        'prenom' => 'Prénom',
        'telephone' => 'Téléphone',
        'section_role' => 'Section du rôle',
    ],

    'personnel' => [
        'diploma_no' => 'N° diplôme',
        'total_km' => 'Total km',
        'date_retour' => 'Date retour',
        'nom' => 'Nom',
        'type_formation' => 'Type de formation',
        'competences' => 'Compétences',
        'identifiants_contact_mis_jour' => 'Identifiants de contact mis à jour.',
        'donnees_salarie_mises_jour' => 'Données salarié mises à jour.',
        'competence_deja_enregistree_pour_membre' => 'Cette compétence est déjà enregistrée pour ce membre.',
        'competence_supprimee' => 'Compétence supprimée.',
        'cotisation_enregistree' => 'Cotisation enregistrée.',
        'dues_mise_jour' => 'Dues mise à jour.',
        'cotisation_supprimee' => 'Cotisation supprimée.',
        'formation_enregistree' => 'Formation enregistrée.',
        'formation_mise_jour' => 'Formation mise à jour.',
        'formation_supprimee' => 'Formation supprimée.',
        'delivre_par' => 'Délivré par',
        'aucune_personne_selectionnee' => 'Aucune personne sélectionnée.',
        'prenom_nom_adresse_messagerie_r' => 'Prénom,Nom,Adresse de messagerie\\r\\n',
        'nature_deplacement' => 'Nature du déplacement',
        'prenom' => 'Prénom',
        'lieu_depart' => 'Lieu de départ',
        'lieu_reunion' => 'Lieu de réunion',
        'date_depart' => 'Date départ',
        'heure_depart' => 'Heure départ',
        'personnel_cree_avec_succes' => 'Personnel créé avec succès.',
        'fiche_personnel_mise_jour' => 'Fiche personnel mise à jour.',
        'impossible_fusionner_fiche_avec_elle' => 'Impossible de fusionner une fiche avec elle-même.',
        'fusion_effectuee_avec_succes' => 'Fusion effectuée avec succès.',
        'dotation_mise_jour' => 'Dotation mise à jour.',
        'bloque' => 'Bloqué',
        'archive' => 'Archivé',
    ],

    'photo' => [
        'added' => '{1} Une photo ajoutée.|[2,*] :count photos ajoutées.',
        'deleted' => '{0} Aucune photo supprimée.|{1} Une photo supprimée.|[2,*] :count photos supprimées.',
        'albums_imported' => 'Albums créés : :albums ; photos importées : :photos.',
        'imported_from_library' => '{1} Une photo importée depuis la bibliothèque.|[2,*] :count photos importées depuis la bibliothèque.',
        'album_cree' => 'Album créé.',
        'album_mis_jour' => 'Album mis à jour.',
        'album_supprime' => 'Album supprimé.',
        'legende_enregistree' => 'Légende enregistrée.',
        'photo_supprimee' => 'Photo supprimée.',
        'couverture_mise_jour' => 'Couverture mise à jour.',
        'aucun_fichier_importe_fichiers_introuvables' => 'Aucun fichier importé (fichiers introuvables ou format non supporté).',
    ],

    'reference' => [
        'category_has_grades' => '{1} Cette catégorie contient un grade et ne peut pas être supprimée.|[2,*] Cette catégorie contient :count grades et ne peut pas être supprimée.',
        'icon_updated' => 'Icône mise à jour pour :grade.',
        'icon_deleted' => 'Icône supprimée pour :grade.',
        'identifier_in_use' => '{1} Cet identifiant est renseigné par un membre et ne peut pas être supprimé.|[2,*] Cet identifiant est renseigné par :count membres et ne peut pas être supprimé.',
        'type_evenement_cree' => 'Type d\'événement créé.',
        'type_evenement_mis_jour' => 'Type d\'événement mis à jour.',
        'type_utilise_par_activites_ne' => 'Ce type est utilisé par des activités et ne peut pas être supprimé.',
        'type_evenement_supprime' => 'Type d\'événement supprimé.',
        'fonction_ajoutee' => 'Fonction ajoutée.',
        'fonction_mise_jour' => 'Fonction mise à jour.',
        'fonction_supprimee' => 'Fonction supprimée.',
        'type_materiel_cree' => 'Type de matériel créé.',
        'type_materiel_mis_jour' => 'Type de matériel mis à jour.',
        'type_utilise_ne_peut_pas' => 'Ce type est utilisé et ne peut pas être supprimé.',
        'type_materiel_supprime' => 'Type de matériel supprimé.',
        'type_consommable_cree' => 'Type de consommable créé.',
        'type_consommable_mis_jour' => 'Type de consommable mis à jour.',
        'type_consommable_supprime' => 'Type de consommable supprimé.',
        'categorie_creee' => 'Catégorie créée.',
        'categorie_mise_jour' => 'Catégorie mise à jour.',
        'categorie_utilisee_par_types_consommable' => 'Cette catégorie est utilisée par des types de consommable et ne peut pas être supprimée.',
        'categorie_supprimee' => 'Catégorie supprimée.',
        'type_vehicule_cree' => 'Type de véhicule créé.',
        'type_vehicule_mis_jour' => 'Type de véhicule mis à jour.',
        'type_utilise_par_vehicules_ne' => 'Ce type est utilisé par des véhicules et ne peut pas être supprimé.',
        'type_vehicule_supprime' => 'Type de véhicule supprimé.',
        'fonction_vehicule_creee' => 'Fonction véhicule créée.',
        'fonction_vehicule_mise_jour' => 'Fonction véhicule mise à jour.',
        'fonction_vehicule_supprimee' => 'Fonction véhicule supprimée.',
        'categorie_grade_creee' => 'Catégorie de grade créée.',
        'type_competence_cree' => 'Type de compétence créé.',
        'type_competence_mis_jour' => 'Type de compétence mis à jour.',
        'type_contient_competences_ne_peut' => 'Ce type contient des compétences et ne peut pas être supprimé.',
        'type_competence_supprime' => 'Type de compétence supprimé.',
        'competence_creee' => 'Compétence créée.',
        'competence_mise_jour' => 'Compétence mise à jour.',
        'competence_utilisee_ne_peut_pas' => 'Cette compétence est utilisée et ne peut pas être supprimée.',
        'competence_supprimee' => 'Compétence supprimée.',
        'identifiant_contact_cree' => 'Identifiant de contact créé.',
        'identifiant_contact_mis_jour' => 'Identifiant de contact mis à jour.',
        'identifiant_contact_supprime' => 'Identifiant de contact supprimé.',
        'hierarchie_competences_creee' => 'Hiérarchie de compétences créée.',
        'hierarchie_competences_mise_jour' => 'Hiérarchie de compétences mise à jour.',
        'hierarchie_competences_supprimee' => 'Hiérarchie de compétences supprimée.',
        'competence_ajoutee_hierarchie' => 'Compétence ajoutée à la hiérarchie.',
        'competence_retiree_hierarchie' => 'Compétence retirée de la hiérarchie.',
    ],

    'vehicle' => [
        'vehicules' => 'Véhicules',
        'vehicule_cree_avec_succes' => 'Véhicule créé avec succès.',
        'vehicule_mis_jour' => 'Véhicule mis à jour.',
        'vehicule_supprime' => 'Véhicule supprimé.',
        'materiel_pas_disponible' => 'Ce matériel n\'est pas disponible.',
        'materiel_embarque' => 'Matériel embarqué.',
        'materiel_debarque' => 'Matériel débarqué.',
    ],

    'ensure_user_is_active' => [
        'compte_pas_droit_se_connecter' => 'Ce compte n\'a pas le droit de se connecter.',
    ],

    'store_document' => [
        'type_fichier_non_autorise' => 'Type de fichier non autorisé.',
    ],

    'ob_document_acl' => [
        'telechargement' => 'Téléchargement',
        'controle_total' => 'Contrôle total',
    ],

    'dashboard' => [
        'insurance' => 'Assurances',
        'to_do' => 'À faire',
        'to_approve' => 'À approuver',
        'to_accept' => 'À accepter',
        'consommables' => 'Consommables',
        'nom_contact_urgence' => 'Nom du contact d’urgence',
        'lieu_naissance' => 'Lieu de naissance',
        'date_naissance' => 'Date de naissance',
        'deuxieme_prenom' => 'Deuxième prénom',
        'telephone' => 'Téléphone',
        'departement_naissance' => 'Département de naissance',
        'prenom_contact_urgence' => 'Prénom du contact d’urgence',
        'telephone_contact_urgence' => 'Téléphone du contact d’urgence',
        'apres_demain' => 'Après-demain',
        'vehicules_indisponibles' => 'Véhicules indisponibles',
        'perimees' => 'Périmées',
        'bientot_perimees' => 'Bientôt périmées',
        'perimes' => 'Périmés',
        'controles_techniques' => 'Contrôles techniques',
        'bientot_perimes' => 'Bientôt périmés',
        'titres_acces' => 'Titres d\'accès',
        'revisions' => 'Révisions',
        'dessous_seuil' => 'En dessous du seuil',
    ],

    'organisation_setup' => [
        'sans_preconfiguration' => 'Sans préconfiguration',
    ],

    'personnel_export' => [
        'ne' => 'Né',
        'born_in' => 'à :place',
        'nationality' => 'Nationalité : :country',
        'phone' => 'Téléphone : :phone',
        'nee' => 'Née',
        'born_on' => ' le :date',
        'medailles_recompenses' => 'Médailles et Récompenses',
    ],

    'require_permission' => [
        'denied' => 'Permission refusée (n° :id).',
    ],

    'convention' => [
        'phone' => '(tél. :phone)',
    ],

    'event_feed' => [
        'public_calendar' => ':name – agenda public',
        'organised_by' => 'Organisé par :',
    ],

    'consumable' => [
        'consommables' => 'Consommables',
    ],

    'expense_note' => [
        'notes_frais' => 'Notes de frais',
    ],

    'replacement' => [
        'remplacements' => 'Remplacements',
    ],

    'repos' => [
        'demi_repos_nuit' => 'Demi repos de Nuit',
        'demi_repos_jour' => 'Demi repos de Jour',
    ],
];
