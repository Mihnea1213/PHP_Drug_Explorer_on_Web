import { apiPost } from '../api.js';
import { $, setStatus } from '../dom.js';
import '../nav.js';

function init() {
    prefillFromQuery();
    $('#resetForm').addEventListener('submit', onReset);
}

function prefillFromQuery() {
    const params = new URLSearchParams(location.search);
    const username = params.get('username');
    if (username) {
        $('#resUsername').value = username;
    }
}

function readForm(form) {
    const data = {};
    for (const [k, v] of new FormData(form).entries()) data[k] = typeof v === 'string' ? v.trim() : v;
    return data;
}

async function onReset(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = readForm(form);
    if (data.new_password !== data.confirm_new_password) {
        setStatus($('#status'), 'Parolele noi introduse nu coincid.', 'error');
        return;
    }
    const submitter = form.querySelector('button[type="submit"]');
    submitter.disabled = true;
    setStatus($('#status'), 'Se proceseaza...', 'info');
    try {
        const res = await apiPost('reset_password', data);
        setStatus($('#status'), res.message || 'Parola a fost schimbata.', 'success');
        form.reset();
    } catch (err) {
        setStatus($('#status'), err.message, 'error');
    } finally {
        submitter.disabled = false;
    }
}

init();
