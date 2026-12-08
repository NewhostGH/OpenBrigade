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
{{-- Files attached to a record (#125). Expects $attachments = AttachmentService::panel(). --}}
<x-ob-card class="mb-3" :title="__('attachments.title') . ($attachments['files']->isNotEmpty() ? ' (' . $attachments['files']->count() . ')' : '')" icon="paperclip" body-class="ob-widget-card-body p-0">
    @if ($attachments['canManage'])
        <form method="POST" enctype="multipart/form-data" action="{{ route('attachment.store', [$attachments['kind'], $attachments['id']]) }}"
              class="d-flex flex-wrap gap-2 align-items-end p-3 border-bottom noprint">
            @csrf
            <div class="flex-grow-1">
                <label class="form-label form-label-sm" for="att-files-{{ $attachments['kind'] }}">{{ __('attachments.files') }}</label>
                <input type="file" name="files[]" multiple required id="att-files-{{ $attachments['kind'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label class="form-label form-label-sm" for="att-sec-{{ $attachments['kind'] }}">{{ __('attachments.security') }}</label>
                <select name="security" id="att-sec-{{ $attachments['kind'] }}" class="form-select form-select-sm">
                    @foreach ($attachments['securities'] as $s)
                        <option value="{{ $s->DS_ID }}">{{ ucfirst($s->DS_LIBELLE) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-upload me-1"></i>{{ __('attachments.upload') }}</button>
        </form>
    @endif
    @if ($attachments['files']->isEmpty())
        <p class="ob-widget-empty p-3 mb-0">{{ __('attachments.empty') }}</p>
    @else
        <table class="table table-sm table-hover mb-0 align-middle" style="font-size:var(--font-size-sm);">
            <thead style="background:var(--ob-header-solid);color:var(--ob-header-text)">
                <tr>
                    <th>{{ __('attachments.col_name') }}</th>
                    <th>{{ __('attachments.security') }}</th>
                    <th>{{ __('attachments.col_added') }}</th>
                    @if ($attachments['canManage'])<th style="width:50px;"></th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($attachments['files'] as $f)
                    <tr>
                        <td><a href="{{ route('attachment.download', $f->D_ID) }}" target="_blank" rel="noopener"><i class="fas fa-file me-1"></i>{{ $f->D_NAME }}</a></td>
                        <td>
                            @if ($attachments['canManage'])
                                <form method="POST" action="{{ route('attachment.update', $f->D_ID) }}">
                                    @csrf @method('PATCH')
                                    <select name="security" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="{{ __('attachments.security') }} {{ $f->D_NAME }}">
                                        @foreach ($attachments['securities'] as $s)
                                            <option value="{{ $s->DS_ID }}" @selected((int) $s->DS_ID === (int) $f->DS_ID)>{{ ucfirst($s->DS_LIBELLE) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            @else
                                <i class="fas fa-{{ (int) $f->F_ID > 0 ? 'lock' : 'lock-open' }} me-1 text-muted"></i>{{ ucfirst((string) $f->DS_LIBELLE) }}
                            @endif
                        </td>
                        <td style="font-size:var(--font-size-xs);color:var(--ob-muted)">
                            {{ $f->D_CREATED_DATE ? \Carbon\Carbon::parse($f->D_CREATED_DATE)->format('d/m/Y') : '' }}
                            @if ($f->P_NOM) · {{ $f->P_PRENOM }} {{ mb_strtoupper($f->P_NOM) }} @endif
                        </td>
                        @if ($attachments['canManage'])
                            <td class="text-end pe-2">
                                <form method="POST" action="{{ route('attachment.destroy', $f->D_ID) }}" data-confirm="{{ __('attachments.delete_confirm', ['name' => $f->D_NAME]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger" aria-label="{{ __('common.delete') }}"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-ob-card>
