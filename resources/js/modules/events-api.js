// All JSON access lives here so the DOM modules never build URLs or parse responses.

const HEADERS = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
};

export class ApiError extends Error {
    constructor(message, status = 0) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
    }
}

export function isAbortError(error) {
    return error instanceof DOMException && error.name === 'AbortError';
}

/**
 * Fetch the remaining capacity for one event.
 *
 * @param {string} url absolute URL of the availability endpoint
 * @param {{signal?: AbortSignal}} options
 * @returns {Promise<{event_id: number, title: string, capacity: number, taken: number, remaining: number, availability: string}>}
 */
export async function fetchAvailability(url, { signal } = {}) {
    const response = await fetch(url, {
        headers: HEADERS,
        credentials: 'same-origin',
        cache: 'no-store',
        signal,
    });

    if (response.status === 404) {
        throw new ApiError('This event is no longer available.', 404);
    }

    if (!response.ok) {
        throw new ApiError(`The server could not answer (${response.status}).`, response.status);
    }

    let payload;

    try {
        payload = await response.json();
    } catch {
        // A 200 response with an HTML error page is still a failure for the client.
        throw new ApiError('The server sent a reply that could not be read.', response.status);
    }

    if (!payload || typeof payload.remaining !== 'number' || typeof payload.capacity !== 'number') {
        throw new ApiError('The reply did not include availability data.', response.status);
    }

    return payload;
}
