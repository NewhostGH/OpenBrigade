@if (! $item->CF_USER_VISIBLE)
    <span class="ob-badge ob-badge-bloqued">{{ __('admin.references.custom_field.badge_hidden') }}</span>
@elseif (! $item->CF_USER_MODIFIABLE)
    <span class="ob-badge ob-badge-int">{{ __('admin.references.custom_field.badge_readonly') }}</span>
@else
    <span class="ob-badge ob-badge-actif">{{ __('admin.references.custom_field.badge_editable') }}</span>
@endif
@if ($item->CF_NUMERIC)
    <span class="ob-badge ob-badge-int">{{ __('admin.references.custom_field.badge_numeric') }}</span>
@endif
@if ($item->CF_TYPE !== 'checkbox' && $item->CF_MAXLENGTH > 0)
    <span class="text-muted ms-1">{{ __('admin.references.custom_field.badge_max', ['n' => $item->CF_MAXLENGTH]) }}</span>
@endif
