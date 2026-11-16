{!! $extra ?? '' !!}
<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" data-ob-ref-edit
        data-url="{{ $edit }}" data-values="{{ json_encode($values, JSON_UNESCAPED_UNICODE) }}"
        title="{{ $label }}" aria-label="{{ $label }}"><i class="fas fa-pen fa-xs" aria-hidden="true"></i></button>
<form method="POST" action="{{ $destroy }}" class="d-inline" data-confirm="{{ $confirm }}">
    @csrf @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1" @disabled(! $deletable)
            title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}"><i class="fas fa-trash fa-xs" aria-hidden="true"></i></button>
</form>
