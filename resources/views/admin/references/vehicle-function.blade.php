@extends('layout.app')

@section('title', __('admin.references.vehicle_function.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-ref-crud id="vfTable"
    :title="__('admin.references.vehicle_function.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$items"
    :columns="[
        ['key' => 'name', 'label' => __('admin.references.vehicle_function.col_name'), 'type' => 'text', 'value' => fn ($i) => $i->TFV_NAME],
        ['key' => 'desc', 'label' => __('admin.references.vehicle_function.col_desc'), 'type' => 'text', 'value' => fn ($i) => $i->TFV_DESCRIPTION],
        ['key' => 'order', 'label' => __('admin.references.col_order'), 'type' => 'text', 'value' => fn ($i) => $i->TFV_ORDER],
    ]"
    :fields="[
        ['name' => 'TFV_NAME', 'label' => __('admin.references.vehicle_function.col_name'), 'maxlength' => 50, 'required' => true, 'placeholder' => __('admin.references.vehicle_function.ph_name')],
        ['name' => 'TFV_DESCRIPTION', 'label' => __('admin.references.vehicle_function.col_desc'), 'maxlength' => 100],
        ['name' => 'TFV_ORDER', 'label' => __('admin.references.col_order'), 'type' => 'number', 'min' => 0, 'max' => 9999, 'required' => true, 'default' => 10],
    ]"
    :store-url="route('admin.references.vehicle-function.store')"
    :update-url="fn ($i) => route('admin.references.vehicle-function.update', $i->TFV_ID)"
    :destroy-url="fn ($i) => route('admin.references.vehicle-function.destroy', $i->TFV_ID)"
    :values="fn ($i) => ['TFV_NAME' => $i->TFV_NAME, 'TFV_DESCRIPTION' => $i->TFV_DESCRIPTION, 'TFV_ORDER' => $i->TFV_ORDER]"
    :confirm="fn ($i) => __('admin.references.vehicle_function.delete_confirm', ['name' => $i->TFV_NAME])"
    :labels="['new' => __('admin.references.vehicle_function.new_title'), 'empty' => __('admin.references.vehicle_function.empty')]"/>

@endsection
