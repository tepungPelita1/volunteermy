import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Alpine component for components/map-picker.blade.php.
// It has no coordinates of its own: it reads and writes name, lat, lng (and radius, if there is one)
// of the form around it, so the form decides what gets saved.
export default (searchUrl, tileUrl) => ({
    query: '',
    results: [],
    message: '',
    searching: false,

    init() {
        // Plain variables, not Alpine state: Leaflet objects break when Alpine wraps them
        const map = L.map(this.$refs.map, { scrollWheelZoom: false });
        L.tileLayer(tileUrl, { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' }).addTo(map);

        const pin = L.marker([0, 0], {
            draggable: true,
            title: 'Drag to move',
            icon: L.divIcon({
                className: '',
                iconSize: [32, 40],
                iconAnchor: [16, 38],
                html: '<svg viewBox="0 0 32 40" width="32" height="40"><path d="M16 38S3 25 3 15a13 13 0 0 1 26 0c0 10-13 23-13 23z" fill="#111" stroke="#fff" stroke-width="2"/><circle cx="16" cy="15" r="5" fill="#fff"/></svg>',
            }),
        });
        const circle = L.circle([0, 0], { radius: 0, color: '#111', weight: 1.5, fillOpacity: 0.06, interactive: false });

        // Form -> map
        const draw = () => {
            const [lat, lng] = [parseFloat(this.lat), parseFloat(this.lng)];

            if (! (Math.abs(lat) <= 90 && Math.abs(lng) <= 180)) {
                pin.remove();
                circle.remove();
                map.setView([4.2, 108.5], 5); // all of Malaysia

                return;
            }

            pin.setLatLng([lat, lng]);

            if (this.radius) {
                const metres = this.radius * 1000;
                map.fitBounds(L.latLng(lat, lng).toBounds(metres * 2)); // toBounds takes the full width, so 2 x radius
                circle.setLatLng([lat, lng]).setRadius(metres).addTo(map);
            } else {
                map.setView([lat, lng], 15);
            }

            pin.addTo(map);
        };

        // Map -> form. A small correction keeps the name; a far move is a different place.
        const moveTo = (point) => {
            const far = ! this.lat || map.distance([this.lat, this.lng], point) > 2000;
            this.choose({ name: far ? 'Pinned location' : this.name, lat: +point.lat.toFixed(7), lng: +point.lng.toFixed(7) });
        };

        pin.on('dragend', () => moveTo(pin.getLatLng()));
        map.on('click', (event) => moveTo(event.latlng.wrap()));

        draw();
        this.$watch('lat', draw);
        this.$watch('lng', draw);
        this.$watch('radius', draw);
    },

    // Browser -> our server -> the geocoding API -> JSON back
    async search() {
        if (this.query.trim().length < 3 || this.searching) return;

        this.searching = true;
        this.message = '';
        this.results = [];

        try {
            const response = await fetch(`${searchUrl}?q=${encodeURIComponent(this.query)}`, { headers: { Accept: 'application/json' } });
            const data = await response.json();

            if (! response.ok) {
                this.message = data.message;
            } else if (data.length === 0) {
                this.message = 'No place found. Try a shorter address, or choose a town.';
            } else {
                this.results = data;
            }
        } catch {
            this.message = 'Address search is not available right now. Choose a town instead.';
        }

        this.searching = false;
    },

    choose(place) {
        this.name = place.name;
        this.lat = place.lat;
        this.lng = place.lng;
        this.results = [];
        this.$dispatch('place-chosen', place);
    },
});
