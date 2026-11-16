<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" data-be-edit
        data-url="{{ route('billable-element.update', $e) }}" data-type="{{ $e->TEF_CODE }}" data-name="{{ $e->EF_NAME }}"
        data-price="{{ number_format($e->EF_PRICE, 2, ',', '') }}" data-section="{{ $e->S_ID }}"
        title="{{ __('common.edit') }}" aria-label="{{ __('common.edit') }}"><i class="fas fa-pen fa-xs" aria-hidden="true"></i></button>
<form method="POST" action="{{ route('billable-element.store') }}" class="d-inline">
    @csrf
    <input type="hidden" name="S_ID" value="{{ $e->S_ID }}">
    <input type="hidden" name="TEF_CODE" value="{{ $e->TEF_CODE }}">
    <input type="hidden" name="EF_NAME" value="{{ \Illuminate\Support\Str::limit($e->EF_NAME, 60 - mb_strlen(__('billable_element.copy_suffix')), '') . __('billable_element.copy_suffix') }}">
    <input type="hidden" name="EF_PRICE" value="{{ $e->EF_PRICE }}">
    <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-1"
            title="{{ __('billable_element.action_duplicate') }}" aria-label="{{ __('billable_element.action_duplicate') }}"><i class="fas fa-copy fa-xs" aria-hidden="true"></i></button>
</form>
<form method="POST" action="{{ route('billable-element.destroy', $e) }}" class="d-inline" data-confirm="{{ __('billable_element.delete_confirm', ['name' => $e->EF_NAME]) }}">
    @csrf @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1"
            title="{{ __('billable_element.action_delete') }}" aria-label="{{ __('billable_element.action_delete') }}"><i class="fas fa-trash fa-xs" aria-hidden="true"></i></button>
</form>
