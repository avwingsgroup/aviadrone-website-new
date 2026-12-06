import type { AlpineMagics } from '../types';

interface OfficePin {
    name: string;
    city: string;
    address: string;
    lat: number;
    lng: number;
}

interface TileSource {
    url: string;
    attribution: string;
}

interface TileConfig {
    primary: TileSource;
    fallback?: TileSource | null;
}

/** How long the primary tile server gets to deliver its first tile. */
const PRIMARY_TIMEOUT_MS = 5000;

/**
 * Interactive office map. Leaflet (and its CSS) is only downloaded when the
 * map scrolls into view, keeping it out of the main bundle. Tile providers
 * come from config('site.map'); if the primary one is unreachable (some
 * networks block tile.openstreetmap.org) the fallback layer takes over.
 */
export function officeMap(offices: OfficePin[], tiles: TileConfig) {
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

                    const layerFor = (source: TileSource) => L.tileLayer(source.url, { maxZoom: 18, attribution: source.attribution });
                    const primary = layerFor(tiles.primary).addTo(map);

                    const fallback = tiles.fallback;
                    if (fallback?.url && fallback.url !== tiles.primary.url) {
                        let primaryWorks = false;
                        let switched = false;
                        let errors = 0;
                        const useFallback = () => {
                            if (primaryWorks || switched) return;
                            switched = true;
                            map.removeLayer(primary);
                            layerFor(fallback).addTo(map);
                        };
                        primary.on('tileload', () => { primaryWorks = true; });
                        primary.on('tileerror', () => { if (++errors >= 3) useFallback(); });
                        window.setTimeout(useFallback, PRIMARY_TIMEOUT_MS);
                    }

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
