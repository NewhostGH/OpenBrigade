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

    // Messages de rejet de fichiers téléversés (App\Services\UploadSecurityService).
    'invalid' => 'Le fichier téléversé est invalide ou corrompu.',
    'too_large' => 'Le fichier dépasse la taille maximale autorisée (:max).',
    'forbidden_type' => 'Ce type de fichier est interdit pour des raisons de sécurité.',
    'bad_extension' => 'Extension non autorisée. Formats acceptés : :list.',
    'dangerous_content' => 'Le contenu du fichier a été identifié comme potentiellement dangereux.',
    'mime_mismatch' => 'Le contenu du fichier (:actual) ne correspond pas à son extension (.:declared).',
    'malware_detected' => 'Un logiciel malveillant a été détecté dans le fichier (:threat).',
    'scan_unavailable' => "L'analyse antivirus est indisponible, le téléversement a été refusé.",

];
