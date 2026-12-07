// Entry point: each behaviour lives in its own module and is attached to data-* hooks.
import { initAvailability } from './modules/availability.js';
import { initEventFilter } from './modules/event-filter.js';
import { initRegistrationForm } from './modules/registration-form.js';

const boot = () => {
    initEventFilter(document);
    initAvailability(document);
    initRegistrationForm(document);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
