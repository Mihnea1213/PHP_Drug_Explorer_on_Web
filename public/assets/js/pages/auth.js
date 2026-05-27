import { apiGet, apiPost } from '../api.js';
import { $, setStatus } from '../dom.js';
import '../nav.js';

async function init() {
    if (await alreadyLoggedIn()) {
        location.replace('account.html');
        return;
    }
    $('#loginForm').addEventListener('submit', onLogin);
}

async function alreadyLoggedIn() {
    try {
        const res = await apiGet('whoami');
        return !!res.is_client;
    } catch {
        return false;
    }
}

function readForm(form) {
    const data = {};
    for (const [k, v] of new FormData(form).entries()) data[k] = typeof v === 'string' ? v.trim() : v;
    return data;
}

async function onLogin(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const submitter = form.querySelector('button[type="submit"]');
    submitter.disabled = true;
    setStatus($('#status'), 'Se proceseaza...', 'info');
    try {
        const data = readForm(form);
        const res = await apiPost('login_client', data);
        try {
            localStorage.setItem('client', JSON.stringify({ username: data.username, ts: Date.now() }));
        } catch { /* localStorage may be blocked */ }
        if (res?.csrf_token) {
            sessionStorage.setItem('client_csrf_token', res.csrf_token);
        }
        setStatus($('#status'), 'Autentificat. Se incarca pagina principala...', 'success');
        location.replace('index.html');
    } catch (err) {
        setStatus($('#status'), err.message, 'error');
        submitter.disabled = false;
    }
}

init();
