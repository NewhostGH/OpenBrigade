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

    // Rejection messages for uploaded files (App\Services\UploadSecurityService).
    'invalid' => 'The uploaded file is invalid or corrupted.',
    'too_large' => 'The file exceeds the maximum allowed size (:max).',
    'forbidden_type' => 'This file type is forbidden for security reasons.',
    'bad_extension' => 'Extension not allowed. Accepted formats: :list.',
    'dangerous_content' => 'The file content was identified as potentially dangerous.',
    'mime_mismatch' => 'The file content (:actual) does not match its extension (.:declared).',
    'malware_detected' => 'Malware was detected in the file (:threat).',
    'scan_unavailable' => 'The antivirus scan is unavailable, so the upload was refused.',

];
