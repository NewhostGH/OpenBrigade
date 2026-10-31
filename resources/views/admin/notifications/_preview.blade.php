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
