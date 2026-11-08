<?php

use App\Services\ListSearch\Lists\GalleryList;

// Lists using the list search (UI plan D2): key => ListDefinition class.
// The key appears in /lists/{key}/… URLs and in the stored choices.
return [
    'lists' => [
        'gallery' => GalleryList::class,
    ],
];
