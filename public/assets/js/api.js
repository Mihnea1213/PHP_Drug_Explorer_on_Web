const ROUTER = 'index.php';

export async function apiGet(action, params = {}) {
    const qs = new URLSearchParams({ action, ...params });
    const res = await fetch(`${ROUTER}?${qs.toString()}`, { credentials: 'same-origin' });
    return parseJson(res);
}

export async function apiPost(action, body = {}, options = {}) {
    const headers = { 'Content-Type': 'application/json', ...(options.headers || {}) };
    const res = await fetch(`${ROUTER}?action=${encodeURIComponent(action)}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers,
        body: JSON.stringify(body)
    });
    return parseJson(res);
}

export async function apiPostJson(url, body = {}, options = {}) {
    const headers = { 'Content-Type': 'application/json', ...(options.headers || {}) };
    const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers,
        body: JSON.stringify(body)
    });
    return parseJson(res);
}

export async function apiPostForm(url, formData, options = {}) {
    const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { ...(options.headers || {}) },
        body: formData
    });
    return parseJson(res);
}

async function parseJson(res) {
    let data;
    try {
        data = await res.json();
    } catch {
        throw apiError(`Răspuns invalid de la server (HTTP ${res.status}).`, res.status, null);
    }
    if (!res.ok || data?.status === 'error') {
        throw apiError(data?.message || `Eroare HTTP ${res.status}.`, res.status, data);
    }
    return data;
}

function apiError(message, status, payload) {
    const err = new Error(message);
    err.status = status;
    err.payload = payload;
    return err;
}
