import type { AlpineMagics } from '../types';

/** Sticky header: transparent over the hero, solid once scrolled; mobile drawer. */
export function siteHeader(overHero = false) {
    return {
        overHero,
        scrolled: false,
        open: false,

        init(this: AlpineMagics & { scrolled: boolean; open: boolean }) {
            const update = () => (this.scrolled = window.scrollY > 24);
            update();
            window.addEventListener('scroll', update, { passive: true });

            this.$watch('open', (value) => {
                document.documentElement.classList.toggle('overflow-hidden', Boolean(value));
            });
        },

        get solid(): boolean {
            return !this.overHero || this.scrolled || this.open;
        },
    };
}
