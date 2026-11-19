{{--
    OpenBrigade
    Copyright (C) 2026 Maximilian NEU

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, see <https://www.gnu.org/licenses/>.
--}}
{{-- Live preview with sample data (POST admin.notifications.preview), in a sandboxed iframe. --}}
<x-ob-card :title="__('notification.preview')" icon="eye">
    <x-slot:actions>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-ob-preview-refresh>
            <i class="fas fa-sync-alt me-1"></i>{{ __('notification.preview_refresh') }}
        </button>
    </x-slot:actions>
    <div class="fw-semibold mb-2" style="font-size:var(--font-size-sm);" data-ob-preview-subject></div>
    <iframe class="w-100 border rounded" style="height:520px; background:#f4f4f7;" sandbox="" title="{{ __('notification.preview') }}" data-ob-preview-frame></iframe>
</x-ob-card>
