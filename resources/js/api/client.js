const TOKEN_KEY = 'specimen_token';

let onUnauthorizedHandler = null;

export function setUnauthorizedHandler(handler) {
    onUnauthorizedHandler = handler;
}

export function getStoredToken() {
    return localStorage.getItem(TOKEN_KEY);
}

export function setStoredToken(token) {
    if (token) {
        localStorage.setItem(TOKEN_KEY, token);
    } else {
        localStorage.removeItem(TOKEN_KEY);
    }
}

export class ApiError extends Error {
    constructor(status, message, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

export async function apiRequest(path, { method = 'GET', body = undefined, handleUnauthorized = true } = {}) {
    const headers = {
        Accept: 'application/json',
    };

    const token = getStoredToken();
    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    const options = { method, headers };

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    let response;
    try {
        response = await fetch(`/api${path}`, options);
    } catch {
        throw new ApiError(0, 'Unable to reach the server. Check your connection and try again.');
    }

    if (response.status === 204) {
        return null;
    }

    let payload = null;
    const contentType = response.headers.get('content-type') || '';
    if (contentType.includes('application/json')) {
        payload = await response.json();
    }

    if (!response.ok) {
        if (response.status === 401 && handleUnauthorized && onUnauthorizedHandler) {
            onUnauthorizedHandler();
        }

        const message = payload?.message || `Request failed (${response.status}).`;
        const errors = payload?.errors || {};
        throw new ApiError(response.status, message, errors);
    }

    return payload;
}
