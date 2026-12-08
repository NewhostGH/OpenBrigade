{{-- Operator + value of one criteria row, by field type. --}}
<select class="form-select form-select-sm" name="c[{{ $i }}][o]" aria-label="{{ __('list_search.operator') }}" data-ob-ls-op>
    @foreach ($field['ops'] as $opKey => $opLabel)
        <option value="{{ $opKey }}" @selected($opKey === $op)>{{ $opLabel }}</option>
    @endforeach
</select>
@if ($field['options'] !== [])
    <select class="form-select form-select-sm" name="c[{{ $i }}][v]" aria-label="{{ __('list_search.value') }}" data-ob-ls-value>
        @foreach ($field['options'] as $optKey => $optLabel)
            <option value="{{ $optKey }}" @selected((string) $optKey === (string) $value)>{{ $optLabel }}</option>
        @endforeach
    </select>
@else
    <input class="form-control form-control-sm" name="c[{{ $i }}][v]" value="{{ $value }}" aria-label="{{ __('list_search.value') }}" data-ob-ls-value
        type="{{ match ($field['type']) { 'number' => 'number', 'date' => 'date', default => 'text' } }}">
@endif
