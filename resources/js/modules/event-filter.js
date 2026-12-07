// Progressive filtering of the server-rendered cards.
// The form still works without JavaScript: it submits to the same route and the server filters.

const DEBOUNCE_MS = 150;

const normalise = (value) => (value || '').trim().toLowerCase();

const availabilityMatches = (cardAvailability, wanted) => {
    if (wanted === '') {
        return true;
    }

    if (wanted === 'available') {
        return cardAvailability !== 'full' && cardAvailability !== 'cancelled' && cardAvailability !== 'draft';
    }

    return cardAvailability === wanted;
};

const describe = (shown, total) => {
    if (shown === total) {
        return `All ${total} events are shown.`;
    }

    return shown === 0
        ? 'No events match the current filters.'
        : `${shown} of ${total} events match the current filters.`;
};

export function initEventFilter(root = document) {
    const form = root.querySelector('[data-filter-form]');
    const list = root.querySelector('[data-event-list]');

    if (!form || !list) {
        return;
    }

    const cards = Array.from(list.querySelectorAll('[data-event-card]'));

    if (cards.length === 0) {
        return;
    }

    const search = form.querySelector('input[name="q"]');
    const category = form.querySelector('select[name="category"]');
    const availability = form.querySelector('select[name="availability"]');
    const count = root.querySelector('[data-result-count]');
    const status = root.querySelector('[data-filter-status]');
    const empty = root.querySelector('[data-filter-empty]');
    const reset = form.querySelector('[data-filter-reset]');

    const apply = () => {
        const term = normalise(search ? search.value : '');
        const wantedCategory = category ? category.value : '';
        const wantedAvailability = availability ? availability.value : '';

        let shown = 0;

        cards.forEach((card) => {
            const haystack = `${card.dataset.title || ''} ${card.dataset.venue || ''}`;
            const visible =
                (term === '' || haystack.includes(term)) &&
                (wantedCategory === '' || card.dataset.category === wantedCategory) &&
                availabilityMatches(card.dataset.availability, wantedAvailability);

            card.classList.toggle('d-none', !visible);
            card.hidden = !visible;

            if (visible) {
                shown += 1;
            }
        });

        if (count) {
            count.textContent = `Showing ${shown} of ${cards.length} events.`;
        }

        if (empty) {
            empty.classList.toggle('d-none', shown > 0);
        }

        if (status) {
            status.textContent = describe(shown, cards.length);
        }
    };

    let timer = null;
    const applySoon = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(apply, DEBOUNCE_MS);
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        apply();
    });

    if (search) {
        search.addEventListener('input', applySoon);
    }

    [category, availability].forEach((select) => {
        if (select) {
            select.addEventListener('change', apply);
        }
    });

    if (reset) {
        reset.addEventListener('click', (event) => {
            event.preventDefault();

            [search, category, availability].forEach((field) => {
                if (field) {
                    field.value = '';
                }
            });

            apply();
        });
    }

    // Reflect the state of any filters the server already applied.
    apply();
}
