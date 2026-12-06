import type { AlpineMagics } from '../types';

interface OfficePin {
    name: string;
    city: string;
    address: string;
    lat: number;
    lng: number;
}

/**
 * Interactive office map. Leaflet (and its CSS) is only downloaded when the
 * map scrolls into view, keeping it out of the main bundle.
 */
export function officeMap(offices: OfficePin[]) {
    return {
        loaded: false,
        failed: false,

        init(this: AlpineMagics & { loaded: boolean; failed: boolean }) {
            const pins = offices.filter((office) => Number.isFinite(office.lat) && Number.isFinite(office.lng));
            if (!pins.length) return;

            const observer = new IntersectionObserver(async ([entry]) => {
                if (!entry.isIntersecting) return;
                observer.disconnect();

                try {
                    const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
                    const map = L.map(this.$refs.canvas, { scrollWheelZoom: false, attributionControl: true });

                    // OpenStreetMap's volunteer tile servers suit low-traffic sites;
                    // see the README before switching to a commercial provider.
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 18,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                    }).addTo(map);

                    const icon = L.divIcon({
                        className: '',
                        html: '<span class="relative flex size-5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-navy-500/50"></span><span class="relative inline-flex size-5 rounded-full border-[3px] border-white bg-navy-700 shadow-lg"></span></span>',
                        iconSize: [20, 20],
                        iconAnchor: [10, 10],
                    });

                    const escape = (value: string) =>
                        value.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c] as string);

                    const bounds = L.latLngBounds([]);
                    for (const office of pins) {
                        L.marker([office.lat, office.lng], { icon, title: office.name, keyboard: true })
                            .addTo(map)
                            .bindPopup(`<strong>${escape(office.name)}</strong><br>${escape(office.address || office.city)}`);
                        bounds.extend([office.lat, office.lng]);
                    }

                    map.fitBounds(bounds.pad(pins.length > 1 ? 0.6 : 0), { maxZoom: 12 });
                    if (pins.length === 1) map.setZoom(13);
                    this.loaded = true;
                } catch {
                    this.failed = true;
                }
            }, { rootMargin: '200px' });

            observer.observe(this.$el);
        },
    };
}
