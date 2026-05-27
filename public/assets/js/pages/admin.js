import { apiPost, apiPostJson, apiPostForm } from '../api.js';
import { $, setStatus } from '../dom.js';
import '../nav.js';

const ADMIN_LOGIN_URL = '../api/admin/login.php';
const ADMIN_IMPORT_URL = '../api/admin/import_csv.php';

function init() {
    $('#adminLoginForm').addEventListener('submit', onLogin);
    $('#adminSetupForm').addEventListener('submit', onSetup);
    $('#importForm').addEventListener('submit', onImport);
    $('#deleteForm').addEventListener('submit', onDelete);
    $('#nukeBtn').addEventListener('click', onNuke);

    if (sessionStorage.getItem('admin_authenticated') === '1' && sessionStorage.getItem('admin_csrf_token')) {
        showPanel();
    }
}

function statusNode() { return $('#status'); }

function showPanel() {
    $('#loginSection').hidden = true;
    $('#setupSection').hidden = true;
    $('#adminPanel').hidden = false;
}

function showLogin() {
    $('#loginSection').hidden = false;
    $('#setupSection').hidden = true;
    $('#adminPanel').hidden = true;
}

function showSetup() {
    $('#loginSection').hidden = true;
    $('#setupSection').hidden = false;
    $('#adminPanel').hidden = true;
}

function readForm(form) {
    const data = {};
    for (const [k, v] of new FormData(form).entries()) {
        data[k] = typeof v === 'string' ? v.trim() : v;
    }
    return data;
}

function csrfHeaders() {
    const token = sessionStorage.getItem('admin_csrf_token');
    return token ? { 'X-CSRF-Token': token } : {};
}

function clearAdminSession() {
    sessionStorage.removeItem('admin_authenticated');
    sessionStorage.removeItem('admin_csrf_token');
}

function handleAuthError(err) {
    if (err.status === 401 || err.status === 403) {
        clearAdminSession();
        showLogin();
    }
}

async function onLogin(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const submitter = form.querySelector('button[type="submit"]');
    submitter.disabled = true;
    setStatus(statusNode(), 'Se autentifica...', 'info');
    try {
        const res = await apiPostJson(ADMIN_LOGIN_URL, {
            username: $('#adminUsername').value.trim(),
            password: $('#adminPassword').value,
        });
        if (res.status === 'setup_required') {
            clearAdminSession();
            showSetup();
            setStatus(statusNode(), res.message || 'Setup necesar.', 'info');
            form.reset();
            return;
        }
        if (!res.csrf_token) {
            throw new Error('Tokenul de securitate nu a fost returnat de server.');
        }
        sessionStorage.setItem('admin_authenticated', '1');
        sessionStorage.setItem('admin_csrf_token', res.csrf_token);
        showPanel();
        setStatus(statusNode(), res.message || 'Autentificat.', 'success');
        form.reset();
    } catch (err) {
        clearAdminSession();
        setStatus(statusNode(), err.message, 'error');
    } finally {
        submitter.disabled = false;
    }
}

async function onSetup(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = readForm(form);
    if (data.new_password !== data.confirm_password) {
        setStatus(statusNode(), 'Parolele noi nu coincid.', 'error');
        return;
    }
    const submitter = form.querySelector('button[type="submit"]');
    submitter.disabled = true;
    setStatus(statusNode(), 'Se salveaza setup-ul...', 'info');
    try {
        const res = await apiPost('setup_admin', {
            new_password: data.new_password,
            confirm_password: data.confirm_password,
            question_id: Number(data.question_id),
            security_answer: data.security_answer,
        });
        setStatus(statusNode(), res.message || 'Setup complet. Te poti loga acum.', 'success');
        form.reset();
        showLogin();
    } catch (err) {
        setStatus(statusNode(), err.message, 'error');
    } finally {
        submitter.disabled = false;
    }
}

async function onImport(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const submitter = form.querySelector('button[type="submit"]');
    submitter.disabled = true;
    setStatus(statusNode(), 'Se incarca fisierul si se proceseaza...', 'info');
    try {
        const fd = new FormData(form);
        const res = await apiPostForm(ADMIN_IMPORT_URL, fd, { headers: csrfHeaders() });
        setStatus(statusNode(), res.message || 'Import realizat.', 'success');
        form.reset();
    } catch (err) {
        handleAuthError(err);
        setStatus(statusNode(), err.message, 'error');
    } finally {
        submitter.disabled = false;
    }
}

async function onDelete(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const dataType = $('#delType').value;
    const year = $('#delYear').value;
    if (!confirm(`Confirmi stergerea datelor "${dataType}" pentru anul ${year}? Operatiunea este ireversibila.`)) {
        return;
    }
    const submitter = form.querySelector('button[type="submit"]');
    submitter.disabled = true;
    setStatus(statusNode(), 'Se sterge...', 'info');
    try {
        const res = await apiPost('delete_year',
            { year: Number(year), data_type: dataType },
            { headers: csrfHeaders() }
        );
        const kind = res.status === 'info' ? 'warning' : 'success';
        setStatus(statusNode(), res.message || 'Stergere efectuata.', kind);
    } catch (err) {
        handleAuthError(err);
        setStatus(statusNode(), err.message, 'error');
    } finally {
        submitter.disabled = false;
    }
}

async function onNuke() {
    if (!confirm('ATENTIE: vei sterge TOATE statisticile (TDI, urgente, capturi, infractiuni, campanii, achizitii). Continui?')) {
        return;
    }
    if (!confirm('Confirmare finala: stergerea este ireversibila. Continui?')) {
        return;
    }
    const btn = $('#nukeBtn');
    btn.disabled = true;
    setStatus(statusNode(), 'Se sterg toate datele...', 'info');
    try {
        const res = await apiPost('nuke_db', {}, { headers: csrfHeaders() });
        setStatus(statusNode(), res.message || 'Baza de date a fost curatata.', 'success');
    } catch (err) {
        handleAuthError(err);
        setStatus(statusNode(), err.message, 'error');
    } finally {
        btn.disabled = false;
    }
}

init();
