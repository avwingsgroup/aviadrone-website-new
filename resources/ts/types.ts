/** Minimal typing for the Alpine global that Livewire ships. */
export interface AlpineMagics {
    $el: HTMLElement;
    $refs: Record<string, HTMLElement>;
    $watch: (property: string, callback: (value: unknown) => void) => void;
    $nextTick: (callback?: () => void) => Promise<void>;
}

export interface AlpineGlobal {
    data: (name: string, factory: (...args: never[]) => object) => void;
}

declare global {
    interface Window {
        Alpine: AlpineGlobal;
    }
}
