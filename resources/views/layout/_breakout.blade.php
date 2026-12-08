{{-- Login and expired-session pages never show inside a window: they take the whole tab (UI plan §4). --}}
<script>if (window.top !== window.self) { window.top.location.href = window.location.href.replace(/([?&])embed=1&?/, '$1').replace(/[?&]$/, ''); }</script>
