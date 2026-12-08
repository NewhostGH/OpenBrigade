{{-- Members tray beside a whiteboard: magnets taken from here are copies. $tray, $can --}}
<aside class="ob-wb-tray" @if ($can) data-drop="{{ json_encode(['kind' => 'tray']) }}" @endif aria-label="{{ __('duty.board_tray') }}">
    <div class="ob-bh">{{ __('duty.board_tray') }}</div>
    @if ($can)@include('duty.partials.drop-here', ['label' => __('duty.board_tray')])@endif
    <input type="search" class="form-control form-control-sm" data-board-filter placeholder="{{ __('duty.board_tray_search') }}" aria-label="{{ __('duty.board_tray_search') }}">
    <div class="ob-wb-tray-list">
        @foreach ($tray as $m)
            @include('duty.partials.magnet', ['person' => ['id' => (int) $m->P_ID, 'name' => mb_strtoupper((string) $m->P_NOM) . ' ' . $m->P_PRENOM], 'from' => ['kind' => 'tray'], 'can' => $can])
        @endforeach
    </div>
</aside>
