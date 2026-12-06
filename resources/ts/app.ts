import './types';
import { initReveal } from './reveal';
import { siteHeader } from './components/header';
import { heroVideo } from './components/hero-video';
import { hudReadout } from './components/hud';
import { processFlow } from './components/process-flow';
import { officeMap } from './components/office-map';

// Registered before Livewire starts Alpine (module scripts run before DOMContentLoaded).
document.addEventListener('alpine:init', () => {
    window.Alpine.data('siteHeader', siteHeader);
    window.Alpine.data('heroVideo', heroVideo);
    window.Alpine.data('hudReadout', hudReadout);
    window.Alpine.data('processFlow', processFlow);
    window.Alpine.data('officeMap', officeMap);
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initReveal);
} else {
    initReveal();
}
