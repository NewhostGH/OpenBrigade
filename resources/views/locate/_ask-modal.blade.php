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
{{--
    Locate on request (#122): the « Demander sa position » dialog.
    $member   ?Personnel  the member asked (member file, Géolocalisation folder), or
    $members  Collection  the members to choose from (Membres ▸ Géolocalisation map): P_ID, P_NOM, P_PRENOM, P_PHONE, P_EMAIL
    $action   string      where the form posts
--}}
@php
    $member ??= null;
    $members ??= collect();
    $contacts = $member !== null ? array_filter(['sms' => $member->P_PHONE, 'email' => $member->P_EMAIL]) : ['sms' => null, 'email' => null];
@endphp
<div class="modal fade" id="locateModal" tabindex="-1" aria-hidden="true" aria-labelledby="locateModalLabel" data-ob-url="modal=add-location-request">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ $action }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="locateModalLabel" style="font-size:var(--font-size-base);">
                    {{ $member !== null ? __('locate.ask_title', ['name' => $member->P_PRENOM.' '.mb_strtoupper($member->P_NOM)]) : __('locate.ask_title_any') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">
                <x-ob-form-errors />
                <p class="small text-muted">{{ __('locate.ask_help') }}</p>
                @if ($member === null)
                    <div class="mb-2">
                        <label class="form-label" for="locatePerson">{{ __('locate.member') }}</label>
                        <select id="locatePerson" name="person_id" class="form-select form-select-sm" required>
                            <option value="">{{ __('locate.member_choose') }}</option>
                            @foreach ($members as $m)
                                <option value="{{ $m->P_ID }}" @selected((int) old('person_id') === (int) $m->P_ID)>{{ mb_strtoupper($m->P_NOM) }} {{ $m->P_PRENOM }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label" for="locateStart">{{ __('locate.starts_at') }}</label>
                        <input type="datetime-local" id="locateStart" name="starts_at" class="form-control form-control-sm" required
                               value="{{ old('starts_at', now()->format('Y-m-d\\TH:i')) }}">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="locateEnd">{{ __('locate.ends_at') }}</label>
                        <input type="datetime-local" id="locateEnd" name="ends_at" class="form-control form-control-sm" required
                               value="{{ old('ends_at', now()->addHours(4)->format('Y-m-d\\TH:i')) }}">
                    </div>
                </div>
                <fieldset class="mb-2">
                    <legend class="form-label fs-6">{{ __('locate.channel') }}</legend>
                    @foreach ($contacts as $ch => $contact)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="channel" id="locateCh{{ $ch }}" value="{{ $ch }}"
                                   @checked(old('channel', ($member === null || $member->P_PHONE) ? 'sms' : 'email') === $ch)>
                            <label class="form-check-label" for="locateCh{{ $ch }}">{{ __('locate.channel_'.$ch) }}@if ($contact) ({{ $contact }})@endif</label>
                        </div>
                    @endforeach
                </fieldset>
                <label class="form-label" for="locateReason">{{ __('locate.reason') }}</label>
                <input type="text" id="locateReason" name="reason" maxlength="200" class="form-control form-control-sm"
                       value="{{ old('reason') }}" placeholder="{{ __('locate.reason_placeholder') }}">
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn btn-sm btn-primary">{{ __('locate.send') }}</button>
            </div>
        </form>
    </div>
</div>
