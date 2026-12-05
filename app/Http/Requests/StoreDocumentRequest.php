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

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a document upload to the library. The permission (47) is enforced
 * by the route middleware; section authorisation happens in the controller.
 */
class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $extensions = implode(',', config('documents.supported_extensions'));
        $maxKb = (int) config('documents.max_size_mb') * 1024;

        return [
            'section_id' => ['required', 'integer'],
            'folder_id' => ['nullable', 'integer'],
            'type' => ['required', 'string', 'exists:type_document,TD_CODE'],
            'userfile' => ['required', 'array', 'min:1'],
            'userfile.*' => ['file', 'extensions:'.$extensions, 'max:'.$maxKb],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return [
            'userfile.*.extensions' => __('messages.store_document.type_fichier_non_autorise'),
            'userfile.*.max' => 'Fichier trop volumineux (max '.config('documents.max_size_mb').' Mo).',
        ];
    }
}
