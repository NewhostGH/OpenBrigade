{{-- Bottom actions: « Supprimer » (own form, hidden) then « Enregistrer ». $save / $delete = form ids. --}}
@props(['save' => null, 'delete' => null])
@if ($save || $delete)
    <div class="d-flex justify-content-end gap-2 mt-3">
        @if ($delete)
            <button type="submit" form="{{ $delete }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1" aria-hidden="true"></i>{{ __('common.delete') }}</button>
        @endif
        @if ($save)
            <button type="submit" form="{{ $save }}" class="btn btn-sm btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i>{{ __('common.save') }}</button>
        @endif
    </div>
@endif
