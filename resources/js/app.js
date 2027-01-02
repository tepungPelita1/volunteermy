import Alpine from 'alpinejs';

window.Alpine = Alpine;

// The map code (Leaflet) is a separate file, downloaded only on pages that have a map
const start = async () => {
    if (document.querySelector('[data-map-picker]')) {
        try {
            const { default: mapPicker } = await import('./map-picker');
            Alpine.data('mapPicker', mapPicker);
        } catch (error) {
            console.error(error); // no map, but the rest of the form must still work
        }
    }

    Alpine.start();

    // Real-time bell, only for logged-in users who have one
    const bell = document.querySelector('meta[name="bell"]');
    if (bell) {
        const { default: listen } = await import('./bell');
        listen(JSON.parse(bell.content));
    }
};

start();
