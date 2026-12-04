{{--
    resources/views/components/location-map.blade.php

    Shows an asset's saved latitude/longitude on a live map, with a Map / Satellite switch
    and links that open the spot in Google Maps.

    Usage (asset detail page):
        <x-location-map :latitude="$asset->latitude" :longitude="$asset->longitude" :name="$asset->asset_name" />
--}}
@props([
    'latitude' => null,
    'longitude' => null,
    'name' => null,
    'height' => '320px',
])

@php
    $hasPoint = is_numeric($latitude) && is_numeric($longitude)
        && abs((float) $latitude) <= 90 && abs((float) $longitude) <= 180;
    $mapId = 'location-map-' . \Illuminate\Support\Str::random(6);
    $coords = $hasPoint ? rtrim(rtrim(number_format((float) $latitude, 7, '.', ''), '0'), '.') . ',' . rtrim(rtrim(number_format((float) $longitude, 7, '.', ''), '0'), '.') : null;
@endphp

@if (! $hasPoint)
    <p class="text-sm text-slate-500">No location has been set for this asset.</p>
@else
    @once
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
            integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    @endonce

    <div class="space-y-3" data-location-map>
        <div id="{{ $mapId }}" style="height: {{ $height }};"
            class="w-full rounded-xl border border-slate-300 relative z-0"></div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
            <span class="text-slate-500">{{ $coords }}</span>
            <a href="https://www.google.com/maps?q={{ $coords }}" target="_blank" rel="noopener"
                class="text-blue-600 hover:underline">Open in Google Maps</a>
            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $coords }}" target="_blank" rel="noopener"
                class="text-blue-600 hover:underline">Get directions</a>
        </div>
    </div>

    <script>
        (function () {
            const element = document.getElementById(@json($mapId));
            if (!element || typeof L === 'undefined') return;

            const point = [{{ (float) $latitude }}, {{ (float) $longitude }}];

            const street = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            });
            const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                attribution: 'Tiles &copy; Esri',
            });

            const map = L.map(element, { layers: [street], scrollWheelZoom: false }).setView(point, 16);
            L.control.layers({ 'Map': street, 'Satellite': satellite }).addTo(map);

            const marker = L.marker(point).addTo(map);
            const label = @json($name);
            if (label) {
                const popup = document.createElement('div');
                popup.textContent = label;
                marker.bindPopup(popup);
            }

            map.once('focus', () => map.scrollWheelZoom.enable());
            setTimeout(() => map.invalidateSize(), 200);
        })();
    </script>
@endif
