// Progressive enhancements for the registration form. Nothing here replaces the native
// constraints or the Laravel validation: the form still submits, and the server stays the
// authority on what is valid.

const ATTENDANCE_COPY = {
    in_person: 'Check in at the venue entrance with your student card; doors open 30 minutes before the start.',
    online: 'The stream link is emailed 24 hours before the event and the recording stays available for 7 days.',
};

const EMAIL_HINT = {
    empty: '',
    valid: 'That address looks usable.',
    invalid: 'Include an @ and a domain, for example name@campus.edu.',
};

function focusErrorSummary() {
    const summary = document.querySelector('[data-error-summary]');

    if (!summary) {
        return;
    }

    summary.focus({ preventScroll: true });

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    summary.scrollIntoView({ block: 'center', behavior: reduceMotion ? 'auto' : 'smooth' });
}

function initCounter(form) {
    const input = form.querySelector('[data-counter-target]');
    const counter = input ? document.getElementById(input.dataset.counterTarget) : null;

    if (!input || !counter) {
        return;
    }

    const limit = Number(input.getAttribute('maxlength')) || 0;

    const update = () => {
        const used = input.value.length;
        counter.textContent = limit > 0 ? `${used}/${limit}` : `${used}`;
        counter.dataset.over = limit > 0 && used >= limit ? 'true' : 'false';
    };

    input.addEventListener('input', update);
    update();
}

function initAttendanceDetail(form) {
    const detail = form.querySelector('[data-attendance-detail]');
    const radios = Array.from(form.querySelectorAll('input[name="attendance_mode"]'));

    if (!detail || radios.length === 0) {
        return;
    }

    const update = () => {
        const chosen = radios.find((radio) => radio.checked);

        if (!chosen) {
            detail.textContent = '';
            detail.hidden = true;
            return;
        }

        detail.textContent = ATTENDANCE_COPY[chosen.value] || '';
        detail.hidden = false;
    };

    radios.forEach((radio) => radio.addEventListener('change', update));
    update();
}

function initEmailHint(form) {
    const email = form.querySelector('#email');
    const hint = form.querySelector('[data-email-hint]');

    if (!email || !hint) {
        return;
    }

    const update = () => {
        const value = email.value.trim();

        if (value === '') {
            hint.textContent = EMAIL_HINT.empty;
            hint.hidden = true;
            return;
        }

        const looksValid = email.validity.valid;
        hint.textContent = looksValid ? EMAIL_HINT.valid : EMAIL_HINT.invalid;
        hint.hidden = false;
    };

    email.addEventListener('blur', update);
    email.addEventListener('input', () => {
        if (hint.hidden === false) {
            update();
        }
    });
}

export function initRegistrationForm(root = document) {
    const form = root.querySelector('[data-registration-form]');

    if (form) {
        initCounter(form);
        initAttendanceDetail(form);
        initEmailHint(form);
    }

    focusErrorSummary();
}
