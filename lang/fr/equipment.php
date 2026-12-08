<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Matériels
    |--------------------------------------------------------------------------
    */

    'title' => 'Matériels',
    'breadcrumb' => 'Matériels',

    // Actions
    'new_equipment' => 'Nouveau matériel',

    // List columns (D2.4b)
    'item_label' => 'matériel',
    'col_type' => 'Type',
    'col_model' => 'Modèle',
    'col_serial' => 'N° série',
    'col_place' => 'Lieu',
    'col_revision' => 'Révision',
    'col_revision_soon' => 'Révision prochaine',
    'col_quantity' => 'Qté',

    // Add / edit (#120)
    'new' => 'Nouveau matériel',
    'edit_title' => 'Matériel : :name',
    'saved' => 'Matériel enregistré.',
    'deleted' => 'Matériel supprimé.',
    'delete' => 'Supprimer',
    'delete_confirm' => 'Supprimer ce matériel ? Il est retiré des activités et ses documents sont supprimés.',
    'read_only' => 'Vous pouvez consulter ce matériel mais pas le modifier.',
    'external_read_only' => 'Matériel mis à disposition : seule la permission 24 permet de le modifier.',
    'section_identity' => 'Identification',
    'section_place' => 'Emplacement et état',
    'section_follow' => 'Suivi',
    'field_type' => 'Type',
    'field_model' => 'Marque / modèle',
    'field_section' => 'Section',
    'field_quantity' => 'Nombre de pièces',
    'field_position' => 'Position',
    'field_serial' => 'N° de série',
    'field_year' => 'Année',
    'field_year_unknown' => 'Inconnue',
    'field_comment' => 'Commentaire',
    'field_inventory' => 'N° d\'inventaire',
    'field_storage' => 'Lieu de stockage',
    'field_revision' => 'Prochaine révision ou péremption',
    'field_size' => 'Taille',
    'field_size_hint' => 'Pour l\'habillement.',
    'field_assigned' => 'Affecté à',
    'field_container' => 'Dans un véhicule ou un lot',
    'field_none' => '— Aucun —',
    'field_external' => 'Mis à disposition (utilisable, non modifiable par les sections)',
    'lot_suffix' => '(lot)',
    'lot_hint' => 'Un lot ne peut être placé que dans un véhicule.',
    'non_operational_hint' => 'Les positions « réformé », « vendu », « détruit »… enregistrent qui a retiré le matériel et quand.',
    'contents' => 'Contenu du lot',
    'contents_empty' => 'Ce lot est vide. Pour y ranger un matériel ou un consommable, choisissez ce lot dans sa fiche.',
    'contents_remove' => 'Retirer du lot',
    'removed_from_lot' => 'Retiré du lot.',
    'col_consumable' => 'Consommable',
];
