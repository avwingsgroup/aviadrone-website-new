import './types';

/** Admin helpers: confirm destructive actions declared with data-confirm. */
document.addEventListener('click', (event) => {
    const target = (event.target as HTMLElement).closest<HTMLElement>('[data-confirm]');
    if (target && !window.confirm(target.dataset.confirm ?? 'Are you sure?')) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);
