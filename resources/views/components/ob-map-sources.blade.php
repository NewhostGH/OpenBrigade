{{--
    ob-map-sources: the map sources (Configuration ▸ Localisation) as JSON for the map scripts,
    once per page (js/ob-map-sources.js reads it). Put it next to any map.
--}}
@once
<script type="application/json" data-ob-map-sources>@json(app(\App\Services\MapSourceService::class)->clientConfig())</script>
@endonce
