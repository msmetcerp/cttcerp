<div
    x-data="{
        lat: $wire.entangle('data.center_latitude').live,
        lng: $wire.entangle('data.center_longitude').live,
        radius: $wire.entangle('data.radius_meters').live,
        geojsonText: $wire.entangle('data.polygon_geojson').live,
        map: null,
        marker: null,
        circle: null,
        polygonLayer: null,
        leafletLoaded: false,
        mapError: null,
        initMap() {
            const loadAssets = () => {
                if (!document.getElementById('leaflet-css-cdn')) {
                    const link = document.createElement('link');
                    link.id = 'leaflet-css-cdn';
                    link.rel = 'stylesheet';
                    link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                    document.head.appendChild(link);
                }
                if (window.L) {
                    this.setupLeaflet();
                    return;
                }
                if (!document.getElementById('leaflet-js-cdn')) {
                    const script = document.createElement('script');
                    script.id = 'leaflet-js-cdn';
                    script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                    script.onload = () => this.setupLeaflet();
                    script.onerror = () => {
                        this.mapError = 'OpenStreetMap Leaflet CDN unavailable in offline environment. Coordinates can still be edited numerically above.';
                    };
                    document.head.appendChild(script);
                } else {
                    const timer = setInterval(() => {
                        if (window.L) {
                            clearInterval(timer);
                            this.setupLeaflet();
                        }
                    }, 150);
                }
            };
            loadAssets();
        },
        setupLeaflet() {
            const L = window.L;
            const startLat = parseFloat(this.lat) || 20.3412510;
            const startLng = parseFloat(this.lng) || 85.8065120;
            const startRadius = parseInt(this.radius) || 45;

            this.map = L.map(this.$refs.mapContainer).setView([startLat, startLng], 18);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 20,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(this.map);

            this.marker = L.marker([startLat, startLng], { draggable: true }).addTo(this.map);
            this.circle = L.circle([startLat, startLng], {
                color: '#d97706',
                fillColor: '#f59e0b',
                fillOpacity: 0.22,
                radius: startRadius
            }).addTo(this.map);

            this.marker.on('dragend', (e) => {
                const pos = e.target.getLatLng();
                this.lat = pos.lat.toFixed(7);
                this.lng = pos.lng.toFixed(7);
                this.syncShapes();
            });

            this.map.on('click', (e) => {
                this.lat = e.latlng.lat.toFixed(7);
                this.lng = e.latlng.lng.toFixed(7);
                this.syncShapes();
            });

            this.$watch('lat', () => this.syncShapes());
            this.$watch('lng', () => this.syncShapes());
            this.$watch('radius', () => this.syncShapes());
            this.$watch('geojsonText', () => this.syncGeoJson());

            this.syncGeoJson();
            this.leafletLoaded = true;
            setTimeout(() => this.map && this.map.invalidateSize(), 250);
        },
        syncShapes() {
            if (!this.map || !this.marker || !this.circle) return;
            const newLat = parseFloat(this.lat);
            const newLng = parseFloat(this.lng);
            const newRadius = parseInt(this.radius) || 45;
            if (isNaN(newLat) || isNaN(newLng)) return;
            this.marker.setLatLng([newLat, newLng]);
            this.circle.setLatLng([newLat, newLng]);
            this.circle.setRadius(newRadius);
            this.map.panTo([newLat, newLng]);
        },
        syncGeoJson() {
            if (!this.map || !window.L) return;
            if (this.polygonLayer) {
                this.map.removeLayer(this.polygonLayer);
                this.polygonLayer = null;
            }
            if (!this.geojsonText) return;
            try {
                const parsed = typeof this.geojsonText === 'string'
                    ? JSON.parse(this.geojsonText)
                    : this.geojsonText;
                if (parsed && typeof parsed === 'object') {
                    this.polygonLayer = window.L.geoJSON(parsed, {
                        style: { color: '#059669', weight: 2, fillOpacity: 0.15 }
                    }).addTo(this.map);
                }
            } catch (e) {
                // Ignore incomplete JSON while user is typing
            }
        }
    }"
    x-init="initMap()"
    wire:ignore
    class="w-full space-y-2"
>
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600 dark:text-gray-300">
        <span>
            <strong>Center:</strong>
            <span x-text="lat || '20.3412510'"></span>,
            <span x-text="lng || '85.8065120'"></span>
            &bull;
            <strong>Radius:</strong> <span x-text="(radius || 45) + ' m'"></span>
        </span>
        <span class="rounded bg-amber-50 px-2 py-0.5 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">
            OpenStreetMap + Leaflet (BSD-2-Clause, ₹0 API cost)
        </span>
    </div>

    <template x-if="mapError">
        <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200" x-text="mapError"></div>
    </template>

    <div
        x-ref="mapContainer"
        style="height: 340px; width: 100%; border-radius: 0.75rem; border: 1px solid rgba(156,163,175,0.35); z-index: 1;"
    ></div>
</div>
