<form method="POST" action="{{ $url }}" class="d-inline" data-confirm="{{ $confirm }}">
    @csrf @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}"><i class="fas fa-trash fa-xs" aria-hidden="true"></i></button>
</form>
