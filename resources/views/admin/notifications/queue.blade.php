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
@extends('layout.app')

@section('title', __('notification.tab_queue') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('admin.notifications.title'), 'url' => route('admin.notifications')],
    ['label' => __('notification.tab_queue')],
]"/>

@include('admin.notifications._tabs', ['active' => 'queue'])

@php($badge = ['pending' => 'ob-badge-int', 'sent' => 'ob-badge-actif', 'failed' => 'ob-badge-bloqued'])

<div class="mx-3 mt-3">
    <x-ob-card :title="__('notification.queue_title')" icon="inbox">
        <x-slot:actions>
            <div class="d-flex gap-2">
                <form method="POST" action="{{ route('admin.notifications.queue.retry-failed') }}">@csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary" @disabled(($counts['failed'] ?? 0) === 0)>
                        <i class="fas fa-redo me-1"></i>{{ __('notification.queue_retry_failed') }}
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.notifications.queue.purge') }}" data-confirm="{{ __('notification.queue_purge_confirm') }}">@csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-broom me-1"></i>{{ __('notification.queue_purge') }}</button>
                </form>
            </div>
        </x-slot:actions>

        <ul class="nav nav-pills mb-3" style="font-size:var(--font-size-sm);">
            <li class="nav-item"><a class="nav-link py-1 {{ $status === null ? 'active' : '' }}" href="{{ route('admin.notifications', ['tab' => 'queue']) }}">{{ __('notification.filter_all') }} <span class="ob-badge ob-badge-int ms-1">{{ $counts->sum() }}</span></a></li>
            @foreach (['pending', 'sent', 'failed'] as $s)
                <li class="nav-item"><a class="nav-link py-1 {{ $status === $s ? 'active' : '' }}" href="{{ route('admin.notifications', ['tab' => 'queue', 'status' => $s]) }}">{{ __('notification.status.'.$s) }} <span class="ob-badge {{ $badge[$s] }} ms-1">{{ $counts[$s] ?? 0 }}</span></a></li>
            @endforeach
        </ul>

        @if ($mails->isEmpty())
            <p class="text-muted mb-0">{{ __('notification.queue_empty') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('notification.col_date') }}</th>
                            <th>{{ __('notification.col_event') }}</th>
                            <th>{{ __('notification.col_recipient') }}</th>
                            <th>{{ __('notification.col_subject') }}</th>
                            <th>{{ __('notification.col_status') }}</th>
                            <th class="text-center">{{ __('notification.col_attempts') }}</th>
                            <th>{{ __('notification.col_sent_at') }}</th>
                            <th class="text-end">{{ __('common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody style="font-size:var(--font-size-sm);">
                        @foreach ($mails as $m)
                            <tr>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($m->created_at)->format('d/m/Y H:i') }}</td>
                                <td>{{ $m->event_key ? __('notification.event.'.$m->event_key) : __('common.empty_value') }}</td>
                                <td>{{ $m->recipient_name ?: $m->recipient }}<div class="text-muted" style="font-size:var(--font-size-xs);">{{ $m->recipient_name ? $m->recipient : '' }}</div></td>
                                <td>{{ $m->subject }}</td>
                                <td>
                                    <span class="ob-badge {{ $badge[$m->status] ?? 'ob-badge-int' }}">{{ __('notification.status.'.$m->status) }}</span>
                                    @if ($m->last_error)
                                        <i class="fas fa-exclamation-circle text-danger ms-1" title="{{ __('notification.queue_error') }} : {{ $m->last_error }}"></i>
                                    @endif
                                </td>
                                <td class="text-center">{{ $m->attempts }}</td>
                                <td class="text-nowrap">{{ $m->sent_at ? \Carbon\Carbon::parse($m->sent_at)->format('d/m/Y H:i') : __('common.empty_value') }}</td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#mailModal"
                                            data-mail-url="{{ route('admin.notifications.queue.show', $m->id) }}" data-mail-subject="{{ $m->subject }}"
                                            title="{{ __('notification.queue_view') }}"><i class="fas fa-eye"></i></button>
                                    @if ($m->status !== 'sent')
                                        <form method="POST" action="{{ route('admin.notifications.queue.retry', $m->id) }}" class="d-inline">@csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="{{ __('notification.queue_retry') }}"><i class="fas fa-redo"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $mails->links() }}
        @endif
    </x-ob-card>
</div>

<div class="modal fade" id="mailModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=view-mail">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mailModalTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="mailModalFrame" class="w-100 border-0" style="height:70vh;" sandbox="" title="{{ __('notification.queue_view') }}"></iframe>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.getElementById('mailModal').addEventListener('show.bs.modal', function (e) {
        document.getElementById('mailModalTitle').textContent = e.relatedTarget.dataset.mailSubject;
        document.getElementById('mailModalFrame').src = e.relatedTarget.dataset.mailUrl;
    });
</script>
@endpush
@endsection
