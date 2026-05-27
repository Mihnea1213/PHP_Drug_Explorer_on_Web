import { apiPost } from '../api.js';
import { $, setStatus } from '../dom.js';
import '../nav.js';

function init() {
    $('#loginForm').addEventListener('submit', onLogin);
    $('#registerForm').addEventListener('submit', onRegister);
    $('#resetForm').addEventListener('submit', onReset);
}

function statusNode() { return $('#status'); }

function readForm(form) {
    const data = {};
    for (const [k, v] of new FormData(form).entries()) data[k] = typeof v === 'string' ? v.trim() : v;
    return data;
}

async function submitForm(action, form, successMessage, onSuccess) {
    const submitter = form.querySelector('button[type="submit"]');
    submitter.disabled = true;
    setStatus(statusNode(), 'Se proceseaza...', 'info');
    try {
        const data = readForm(form);
        const res = await apiPost(action, data);
        setStatus(statusNode(), res.message || successMessage, 'success');
        onSuccess?.(res, data);
    } catch (err) {
        setStatus(statusNode(), err.message, 'error');
    } finally {
        submitter.disabled = false;
    }
}

async function onLogin(event) {
    event.preventDefault();
    await submitForm('login_client', event.currentTarget, 'Autentificat.', (res, data) => {
        try {
            localStorage.setItem('client', JSON.stringify({ username: data.username, ts: Date.now() }));
        } catch { /* localStorage might be blocked, ignore */ }
        if (res?.csrf_token) {
            sessionStorage.setItem('client_csrf_token', res.csrf_token);
        }
        event.currentTarget.reset();
    });
}

async function onRegister(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = readForm(form);
    if (data.password !== data.confirm_password) {
        setStatus(statusNode(), 'Parolele introduse nu coincid.', 'error');
        return;
    }
    await submitForm('register_client', form, 'Cont creat.', () => form.reset());
}

async function onReset(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = readForm(form);
    if (data.new_password !== data.confirm_new_password) {
        setStatus(statusNode(), 'Parolele noi introduse nu coincid.', 'error');
        return;
    }
    await submitForm('reset_password', form, 'Parola schimbata.', () => form.reset());
}

init();
