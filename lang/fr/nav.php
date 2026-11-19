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
    | Chaînes de navigation (barre latérale et barre supérieure)
    |--------------------------------------------------------------------------
    */

    // Barre latérale
    'home' => 'Accueil',
    'search_placeholder' => 'Rechercher…',
    'search_aria' => 'Rechercher dans le menu',
    'search_clear' => 'Effacer la recherche',
    'pin' => 'Épingler dans la barre',
    'unpin' => 'Retirer du raccourci',
    'pin_aria' => 'Épingler',
    'unpin_aria' => 'Désépingler',
    'collapse_menu' => 'Réduire le menu',
    'expand_menu' => 'Déplier le menu',
    'main_menu' => 'Menu principal',
    'menu' => 'Menu',
    'close_menu' => 'Fermer le menu',
    'search_empty' => 'Aucun résultat',

    // Barre supérieure
    'shortcuts_hint' => 'Épinglez des raccourcis depuis le menu latéral',
    'shortcuts_aria' => 'Raccourcis épinglés',
    'more' => 'Plus',
    'context_aria' => 'Section et rôle actifs',
    'section_search' => 'Rechercher une section…',
    'all_my_sections_sub' => 'Vue consolidée',
    'act_as' => 'Agir en tant que',
    'all_my_roles_sub' => 'Droits cumulés',
    'active_section' => 'Section active',
    'all_my_sections' => 'Toutes',
    'no_section_assigned' => 'Aucune section affectée',
    'section_badge_org' => 'organisation',
    'section_badge_site' => 'site',
    'active_role' => 'Rôle actif',
    'all_my_roles' => 'Tous',
    'role_inherited' => 'hérité',
    'quick_add' => 'Ajout rapide',
    'add_personnel' => 'Personnel',
    'add_event' => 'Activité',
    'add_vehicle' => 'Véhicule',
    'add_equipment' => 'Matériel',
    'add_consumable' => 'Consommable',
    'help' => 'À propos',

    // Menu utilisateur
    'my_account' => 'Mon compte',
    'my_profile' => 'Mon profil',
    'my_section' => 'Ma section',
    'my_preferences' => 'Mes préférences',
    'logout' => 'Déconnexion',
    'windows_dock' => 'Fenêtres réduites',
    'windows_full' => 'Quatre fenêtres au plus : fermez-en une d\'abord.',
    'window_reopen' => 'Rouvrir la fenêtre',
    'window_reduce' => 'Réduire',
    'window_main' => 'Ouvrir en page principale',
    'window_close' => 'Fermer',
    'window_detach' => 'Ouvrir cette page en fenêtre',
    'window_open' => 'Ouvrir en fenêtre',

    // Repli par défaut des libellés de contexte
    'section_fallback' => 'Section',
    'role_fallback' => 'Rôle',

    // Menu (config/navigation.php); the words that depend on the organisation come from vocab().
    'groups' => [
        'dashboard' => 'Tableau de bord',
        'planning' => 'Mon planning',
        'operations' => 'Opérations',
        'communication' => 'Communication',
        'documents' => 'Documents',
        'clients' => 'Clients',
        'organisation' => 'Organisation',
        'statistics' => 'Statistiques',
        'admin' => 'Administration',
    ],
    'items' => [
        'calendar' => 'Calendrier',
        'availability' => 'Disponibilités',
        'absences' => 'Absences',
        'rest' => 'Repos',
        'timesheet' => 'Horaires',
        'replacements' => 'Remplacements',
        'activity_map' => 'Carte des activités',
        'directory' => 'Annuaire',
        'photo_directory' => 'Trombinoscope',
        'skills' => 'Compétences',
        'dues' => 'Cotisations',
        'expenses' => 'Notes de frais',
        'geolocation' => 'Géolocalisation',
        'equipment' => 'Matériels',
        'consumables' => 'Consommables',
        'message' => 'Message',
        'alert' => 'Alerte',
        'chat' => 'Chat',
        'news' => 'Actualités',
        'sms_history' => 'Historique SMS',
        'library' => 'Bibliothèque',
        'photos' => 'Album photos',
        'clients' => 'Clients',
        'billable' => 'Éléments facturables',
        'org_chart' => 'Organigramme',
        'map' => 'Cartographie',
        'stats_dashboard' => 'Tableau de bord',
        'annual_report' => 'Bilan annuel',
        'financial_report' => 'Bilan financier',
        'reporting' => 'Rapports',
        'settings' => 'Options',
        'features' => 'Fonctionnalités',
        'references' => 'Paramétrage',
        'duty_types' => 'Types de garde',
        'document_templates' => 'Modèles de documents',
        'notifications' => 'Notifications',
        'security' => 'Sécurité',
        'permissions' => 'Permissions',
        'monitoring' => 'Monitoring',
        'connected_users' => 'Connexions',
        'backup' => 'Sauvegarde',
        'maintenance' => 'Maintenance',
        'plugins' => 'Plugins',
    ],
];
