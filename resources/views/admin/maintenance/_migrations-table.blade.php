<div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th style="width:80px;">{{ __('admin.maintenance.col_status') }}</th>
                            <th>{{ __('admin.maintenance.col_migration') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $m)
                        <tr>
                            <td class="align-middle">
                                @if($m['ran'])
                                    <span class="ob-badge ob-badge-int"><i class="fas fa-check me-1"></i>{{ __('admin.maintenance.status_ran') }}</span>
                                @else
                                    <span class="ob-badge ob-badge-bloqued"><i class="fas fa-clock me-1"></i>{{ __('admin.maintenance.status_pending') }}</span>
                                @endif
                            </td>
                            <td class="align-middle font-monospace" style="font-size:var(--font-size-xs);">
                                {{ $m['name'] }}
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
