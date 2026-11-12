<?php

return [
    'menu' => 'Documents',
    'reference' => 'Activité n° :code, imprimé le :date',
    'info_dates' => 'Dates :',
    'info_place' => 'Lieu :',
    'info_chief' => 'Responsable :',
    'info_trainers' => 'Formateurs :',
    'col_name' => 'Nom Prénom',
    'col_born' => 'Né(e) le',

    'attendance' => [
        'label' => 'Fiche de présence (PDF)',
        'file' => 'fiche-presence',
        'title' => 'FICHE DE PRÉSENCE',
        'signature' => 'Signature',
    ],
    'callup' => [
        'label' => 'Convocations individuelles (PDF)',
        'label_own' => 'Ma convocation (PDF)',
        'file' => 'convocation',
        'title' => 'CONVOCATION',
        'body' => 'Vous êtes convoqué(e) à l\'activité « :activity », qui aura lieu :dates, à l\'adresse suivante : :place.',
        'contact' => 'Responsable de l\'activité : :name :phone',
        'closing' => 'En cas d\'empêchement, merci de prévenir le responsable de l\'activité au plus tôt.',
    ],
    'trainees' => [
        'label' => 'Liste des stagiaires (PDF)',
        'file' => 'liste-stagiaires',
        'title' => 'LISTE DES STAGIAIRES',
        'birthplace' => 'Lieu de naissance',
        'section' => 'Section',
    ],
    'callup-group' => [
        'label' => 'Convocation collective (PDF)',
        'file' => 'convocation-collective',
        'title' => 'CONVOCATION COLLECTIVE',
        'body' => 'Les personnes suivantes sont convoquées à l\'activité ci-dessus.',
        'phone' => 'Téléphone',
        'function' => 'Fonction',
    ],
];
