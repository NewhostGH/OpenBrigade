@extends('layout.app')

@section('title', __('admin.references.contact_type.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-ref-crud id="ctTable"
    :title="__('admin.references.contact_type.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$items"
    :columns="[
        ['key' => 'icon', 'label' => '', 'type' => 'html', 'exportable' => false, 'value' => fn ($i) => '<i class=\''.e($i->CT_ICON).'\' aria-hidden=\'true\'></i>'],
        ['key' => 'name', 'label' => __('admin.references.col_name'), 'type' => 'text', 'value' => fn ($i) => $i->CONTACT_TYPE],
        ['key' => 'iconclass', 'label' => __('admin.references.contact_type.col_icon_class'), 'type' => 'text', 'value' => fn ($i) => $i->CT_ICON],
        ['key' => 'usage', 'label' => __('admin.references.contact_type.col_usage'), 'type' => 'text', 'value' => fn ($i) => $i->nb_used],
    ]"
    :fields="[
        ['name' => 'CONTACT_TYPE', 'label' => __('admin.references.col_name'), 'maxlength' => 30, 'required' => true, 'placeholder' => __('admin.references.contact_type.ph_name')],
        ['name' => 'CT_ICON', 'label' => __('admin.references.contact_type.col_icon_class'), 'maxlength' => 60, 'required' => true, 'placeholder' => __('admin.references.contact_type.ph_icon'), 'help' => strip_tags(__('admin.references.contact_type.icon_hint'))],
    ]"
    :store-url="route('admin.references.contact-type.store')"
    :update-url="fn ($i) => route('admin.references.contact-type.update', $i->CT_ID)"
    :destroy-url="fn ($i) => route('admin.references.contact-type.destroy', $i->CT_ID)"
    :values="fn ($i) => ['CONTACT_TYPE' => $i->CONTACT_TYPE, 'CT_ICON' => $i->CT_ICON]"
    :confirm="fn ($i) => __('admin.references.contact_type.delete_confirm', ['name' => $i->CONTACT_TYPE])"
    :labels="['new' => __('admin.references.contact_type.new_title'), 'empty' => __('admin.references.contact_type.empty')]"/>

@endsection
