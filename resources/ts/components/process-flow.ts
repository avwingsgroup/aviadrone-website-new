import type { AlpineMagics } from '../types';

/**
 * Five-stage operational model: auto-advances while visible until the
 * visitor picks a stage themselves.
 */
export function processFlow(total: number, intervalMs = 5200) {
    return {
        active: 0,
        total,
        auto: true,
        progress: 0,

        init(this: AlpineMagics & { active: number; auto: boolean; progress: number; total: number }) {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.auto = false;
                return;
            }

            let visible = false;
            new IntersectionObserver(([entry]) => (visible = entry.isIntersecting), { threshold: 0.3 }).observe(this.$el);

            let previous = performance.now();
            const frame = (now: number) => {
                const delta = now - previous;
                previous = now;
                if (this.auto && visible) {
                    this.progress += delta / intervalMs;
                    if (this.progress >= 1) {
                        this.progress = 0;
                        this.active = (this.active + 1) % this.total;
                    }
                }
                if (this.auto) window.requestAnimationFrame(frame);
            };
            window.requestAnimationFrame(frame);
        },

        select(this: { active: number; auto: boolean; progress: number }, index: number) {
            this.active = index;
            this.auto = false;
            this.progress = 1;
        },
    };
}
