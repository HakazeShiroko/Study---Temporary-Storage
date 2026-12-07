// Live availability for the selected event: loading, success, full (empty) and error states.
// Rapid selection changes cancel the previous request, so a stale reply can never be shown.

import { fetchAvailability, isAbortError } from './events-api.js';

export function initAvailability(root = document) {
    const form = root.querySelector('[data-registration-form]');
    const select = form ? form.querySelector('[data-event-select]') : null;
    const status = form ? form.querySelector('[data-availability-status]') : null;
    const baseUrl = form ? form.dataset.availabilityUrl : '';

    if (!form || !select || !status || !baseUrl) {
        return;
    }

    let controller = null;
    let latest = 0;

    const setState = (state, message) => {
        status.dataset.state = state;
        status.textContent = message;
    };

    const idle = 'Choose an event to see how many places are left.';

    const load = async () => {
        const eventId = select.value;

        // Cancel the request in flight before starting another one.
        if (controller) {
            controller.abort();
            controller = null;
        }

        if (eventId === '') {
            setState('idle', idle);
            return;
        }

        const requestId = ++latest;
        controller = new AbortController();
        setState('loading', 'Checking how many places are left…');

        try {
            const data = await fetchAvailability(
                `${baseUrl}/${encodeURIComponent(eventId)}/availability`,
                { signal: controller.signal }
            );

            if (requestId !== latest) {
                return; // a newer selection is already loading
            }

            if (data.remaining <= 0) {
                setState('empty', `${data.title} is full. Email the organiser to join the waitlist.`);
                return;
            }

            setState(
                'success',
                `${data.remaining} of ${data.capacity} places left for ${data.title}.`
            );
        } catch (error) {
            if (isAbortError(error) || requestId !== latest) {
                return;
            }

            setState('error', `${error.message} Choose the event again to retry.`);
        } finally {
            if (requestId === latest) {
                controller = null;
            }
        }
    };

    select.addEventListener('change', load);

    // A failed submission re-renders the page with the previous choice; show its capacity again.
    if (select.value !== '') {
        load();
    }
}
