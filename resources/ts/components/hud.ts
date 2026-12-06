import type { AlpineMagics } from '../types';

interface Waypoint {
    lat: number;
    lng: number;
}

/**
 * Animated flight-telemetry readout for the hero overlay. The track loops
 * between the configured waypoints (the company's office locations).
 * Decorative only: it is hidden from assistive technology.
 */
export function hudReadout(waypoints: Waypoint[]) {
    return {
        lat: '',
        lng: '',
        heading: '000',
        altitude: '0120',
        speed: '064',

        init(this: AlpineMagics & Record<'lat' | 'lng' | 'heading' | 'altitude' | 'speed', string>) {
            if (waypoints.length < 2) return;

            const legMs = 14000;
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const format = (value: number, positive: string, negative: string, pad: number) => {
                const abs = Math.abs(value);
                const deg = Math.floor(abs);
                const min = (abs - deg) * 60;
                return `${String(deg).padStart(pad, '0')}°${min.toFixed(3).padStart(6, '0')}′${value >= 0 ? positive : negative}`;
            };

            let last = 0;
            const tick = (now: number) => {
                if (now - last > 120) {
                    last = now;
                    const t = (now % (legMs * waypoints.length)) / legMs;
                    const leg = Math.floor(t);
                    const p = t - leg;
                    const ease = p < 0.5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2;
                    const a = waypoints[leg % waypoints.length];
                    const b = waypoints[(leg + 1) % waypoints.length];
                    const lat = a.lat + (b.lat - a.lat) * ease;
                    const lng = a.lng + (b.lng - a.lng) * ease;
                    const bearing = (Math.atan2(b.lng - a.lng, b.lat - a.lat) * 180) / Math.PI;

                    this.lat = format(lat, 'N', 'S', 2);
                    this.lng = format(lng, 'E', 'W', 3);
                    this.heading = String(Math.round((bearing + 360) % 360)).padStart(3, '0');
                    this.altitude = String(Math.round(120 + Math.sin(now / 2400) * 6)).padStart(4, '0');
                    this.speed = String(Math.round(62 + Math.sin(now / 1700) * 4)).padStart(3, '0');
                }
                if (!reduceMotion) window.requestAnimationFrame(tick);
            };
            window.requestAnimationFrame(tick);
        },
    };
}
