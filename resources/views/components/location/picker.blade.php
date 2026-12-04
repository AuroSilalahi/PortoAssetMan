{{--
    resources/views/components/location-picker.blade.php

    A map for the create/edit forms. Click the map or drag the pin and the form's
    inputs named "latitude" and "longitude" are filled in. Typing numbers moves the pin.
    Place it AFTER the latitude/longitude inputs.

    Usage:  <x-location-picker />
--}}
@props([
    'height' => '320px',
])

@php
    $mapId = 'location-picker-' . \Illuminate\Support\Str::random(6);
@endphp

@once
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@endonce

<div class="space-y-2" data-location-picker>
    <div class="flex items-center justify-between gap-3">
        <p class="text-xs text-slate-500">
            Click the map or drag the pin to set the location. Latitude and longitude fill in automatically.
        </p>
        <button type="button" id="{{ $mapId }}-locate"
            class="shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
            Use my location
        </button>
    </div>

    <div id="{{ $mapId }}" style="height: {{ $height }};"
        class="w-full rounded-xl border border-slate-300 relative z-0"></div>
</div>

<script>
    (function () {
        const element = document.getElementById(@json($mapId));
        const latInput = document.querySelector('input[name="latitude"]');
        const lngInput = document.querySelector('input[name="longitude"]');
        if (!element || !latInput || !lngInput || typeof L === 'undefined') return;

        const isValid = (lat, lng) =>
            Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;

        const street = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        });
        const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: 'Tiles &copy; Esri',
        });

        const map = L.map(element, { layers: [street] });
        L.control.layers({ 'Map': street, 'Satellite': satellite }).addTo(map);

        let marker = null;

        function write(lat, lng) {
            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);
        }

        function place(lat, lng, zoom) {
            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', function () {
                    const p = marker.getLatLng();
                    write(p.lat, p.lng);
                });
            } else {
                marker.setLatLng([lat, lng]);
            }
            if (zoom) map.setView([lat, lng], zoom);
        }

        function syncFromInputs() {
            const lat = parseFloat(latInput.value);
            const lng = parseFloat(lngInput.value);
            if (isValid(lat, lng)) place(lat, lng, 16);
        }

        const startLat = parseFloat(latInput.value);
        const startLng = parseFloat(lngInput.value);
        if (isValid(startLat, startLng)) {
            map.setView([startLat, startLng], 16);
            place(startLat, startLng);
        } else {
            map.setView([-2.5, 118], 5);
        }

        map.on('click', function (event) {
            write(event.latlng.lat, event.latlng.lng);
            place(event.latlng.lat, event.latlng.lng);
        });

        latInput.addEventListener('change', syncFromInputs);
        lngInput.addEventListener('change', syncFromInputs);

        document.getElementById(@json($mapId . '-locate')).addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Your browser does not support location.');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                function (position) {
                    write(position.coords.latitude, position.coords.longitude);
                    place(position.coords.latitude, position.coords.longitude, 17);
                },
                function () { alert('Could not get your location. Click the map instead.'); }
            );
        });

        setTimeout(function () { map.invalidateSize(); }, 200);
    })();
</script>
