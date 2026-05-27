import { apiGet, apiPost } from '../api.js';
import { $, setStatus } from '../dom.js';
import '../nav.js';

const DATE_FMT = new Intl.DateTimeFormat('ro-RO', { dateStyle: 'long' });

async function init() {
    const session = await fetchSession();
    if (!session?.is_client) {
        location.replace('auth.html');
        return;
    }
    populate(session);
    $('#accountLogout').addEventListener('click', onLogout);
}

async function fetchSession() {
    try {
        return await apiGet('whoami');
    } catch {
        return null;
    }
}

function readLocalClient() {
    try {
        const raw = localStorage.getItem('client');
        return raw ? JSON.parse(raw) : null;
    } catch {
        return null;
    }
}

function populate(session) {
    const username = session.client_username || readLocalClient()?.username || '—';
    $('#accountUsername').textContent = username;

    const local = readLocalClient();
    if (local?.ts) {
        $('#accountSince').textContent = DATE_FMT.format(new Date(local.ts));
    } else {
        $('#accountSince').textContent = 'Necunoscut';
    }

    const link = $('#changePasswordLink');
    if (username && username !== '—') {
        link.href = `reset.html?username=${encodeURIComponent(username)}`;
    }
}

async function onLogout(event) {
    const btn = event.currentTarget;
    btn.disabled = true;
    setStatus($('#status'), 'Se proceseaza...', 'info');
    try {
        await apiPost('client_logout');
    } catch { /* server session may already be gone */ }
    sessionStorage.removeItem('client_csrf_token');
    localStorage.removeItem('client');
    location.replace('auth.html');
}

init();
