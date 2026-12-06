import type { AlpineMagics } from '../types';

interface HeroSources {
    desktop: string[];
    mobile: string[];
}

const FADE_MS = 1400;

/**
 * Cinematic hero: plays a sequence of aerial clips with crossfades between two
 * <video> layers. Loads only after the page has finished loading (the poster
 * image is the LCP element), and stays off for reduced-motion / data-saver users.
 */
export function heroVideo(sources: HeroSources) {
    return {
        playing: false,
        enabled: true,

        init(this: AlpineMagics & { playing: boolean; enabled: boolean }) {
            const connection = (navigator as Navigator & { connection?: { saveData?: boolean; effectiveType?: string } }).connection;
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (reduceMotion || connection?.saveData || /2g$/.test(connection?.effectiveType ?? '')) {
                this.enabled = false;
                return;
            }

            const list = window.matchMedia('(max-width: 767px)').matches ? sources.mobile : sources.desktop;
            const layers = [this.$refs.videoA, this.$refs.videoB] as HTMLVideoElement[];
            let index = 0;
            let front = 0;
            let switching = false;

            const prepare = (video: HTMLVideoElement, src: string) => {
                video.muted = true;
                video.playsInline = true;
                if (video.getAttribute('src') !== src) {
                    video.src = src;
                    video.load();
                }
            };

            const crossfade = () => {
                if (switching || list.length < 2) return;
                switching = true;
                index = (index + 1) % list.length;
                const next = layers[1 - front];
                const current = layers[front];
                prepare(next, list[index]);
                next.currentTime = 0;
                next.play().then(() => {
                    next.style.opacity = '1';
                    current.style.opacity = '0';
                    window.setTimeout(() => {
                        current.pause();
                        front = 1 - front;
                        switching = false;
                    }, FADE_MS);
                }).catch(() => (switching = false));
            };

            const onTime = (event: Event) => {
                const video = event.target as HTMLVideoElement;
                if (video === layers[front] && video.duration && video.duration - video.currentTime < FADE_MS / 1000 + 0.2) {
                    crossfade();
                }
            };

            const start = () => {
                const first = layers[0];
                prepare(first, list[0]);
                first.loop = list.length === 1;
                layers.forEach((video) => video.addEventListener('timeupdate', onTime));
                first.play().then(() => {
                    first.style.opacity = '1';
                    this.playing = true;
                }).catch(() => (this.enabled = false));
            };

            // Pause when the hero is off screen or the tab is hidden.
            const visibility = new IntersectionObserver(([entry]) => {
                const video = layers[front];
                if (!this.playing) return;
                entry.isIntersecting && !document.hidden ? video.play().catch(() => {}) : video.pause();
            });
            visibility.observe(this.$el);
            document.addEventListener('visibilitychange', () => {
                if (!this.playing) return;
                document.hidden ? layers[front].pause() : layers[front].play().catch(() => {});
            });

            if (document.readyState === 'complete') {
                window.setTimeout(start, 150);
            } else {
                window.addEventListener('load', () => window.setTimeout(start, 150), { once: true });
            }
        },
    };
}
