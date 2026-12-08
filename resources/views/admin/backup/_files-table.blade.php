<div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('admin.backup.col_file') }}</th>
                            <th style="width:120px;" class="text-end">{{ __('admin.backup.col_size') }}</th>
                            <th style="width:170px;">{{ __('admin.backup.col_date') }}</th>
                            <th style="width:180px;" class="text-end">{{ __('common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $f)
                        <tr>
                            <td class="align-middle font-monospace" style="font-size:var(--font-size-xs);">
                                {{ $f['filename'] }}
                            </td>
                            <td class="align-middle text-end" style="font-size:var(--font-size-sm);">
                                {{ $f['size_kb'] }} {{ __('admin.backup.unit_kb') }}
                            </td>
                            <td class="align-middle" style="font-size:var(--font-size-sm);">
                                {{ $f['date']->format('d/m/Y H:i') }}
                            </td>
                            <td class="align-middle text-end">
                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="{{ route('admin.backup.download', $f['filename']) }}"
                                       class="btn btn-sm btn-outline-primary" title="{{ __('admin.backup.title_download') }}">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-warning"
                                            title="{{ __('admin.backup.title_restore') }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#restoreModal"
                                            data-filename="{{ $f['filename'] }}"
                                            data-date="{{ $f['date']->format('d/m/Y H:i') }}">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.backup.destroy', $f['filename']) }}"
                                          data-confirm="Supprimer {{ $f['filename'] }} ?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('common.delete') }}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
