import { apiGet, apiPost } from '../api.js';
import { $, setStatus } from '../dom.js';
import '../nav.js';

async function init() {
    if (await alreadyLoggedIn()) {
        location.replace('account.html');
        return;
    }
    $('#registerForm').addEventListener('submit', onRegister);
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

async function onRegister(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = readForm(form);
    if (data.password !== data.confirm_password) {
        setStatus($('#status'), 'Parolele introduse nu coincid.', 'error');
        return;
    }
    const submitter = form.querySelector('button[type="submit"]');
    submitter.disabled = true;
    setStatus($('#status'), 'Se proceseaza...', 'info');
    try {
        const res = await apiPost('register_client', data);
        setStatus($('#status'), (res.message || 'Cont creat.') + ' Te poti loga acum.', 'success');
        form.reset();
        setTimeout(() => location.assign('auth.html'), 1200);
    } catch (err) {
        setStatus($('#status'), err.message, 'error');
    } finally {
        submitter.disabled = false;
    }
}

init();
