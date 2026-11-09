<?php

return [
    // Directory of the fonts generated for tc-lib-pdf (`composer pdf-fonts`, built into the Docker image).
    'fonts_path' => env('PDF_FONTS_PATH', base_path('vendor/tecnickcom/tc-lib-pdf-font/target/fonts')),

    'font' => 'dejavusans',
    'font_size' => 9,
    'margin' => 12, // mm
];
