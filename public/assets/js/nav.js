import { apiPost } from './api.js';

function adminAuthenticated() {
    return sessionStorage.getItem('admin_authenticated') === '1';
}

function clientHint() {
    return !!localStorage.getItem('client');
}

function clearLocalAuth() {
    sessionStorage.removeItem('admin_authenticated');
    sessionStorage.removeItem('admin_csrf_token');
    sessionStorage.removeItem('client_csrf_token');
    localStorage.removeItem('client');
}

async function onLogout(btn) {
    btn.disabled = true;
    // Server-side logout only unsets the keys for one role, so call both if both
    // are present locally to avoid leaving a half-authenticated session behind.
    const actions = [];
    if (adminAuthenticated()) actions.push('admin_logout');
    if (clientHint()) actions.push('client_logout');
    for (const action of actions) {
        try {
            await apiPost(action);
        } catch {
            // Session may already be gone server-side; we still clear locally below.
        }
    }
    clearLocalAuth();
    location.href = 'index.html';
}

export function initNav() {
    if (clientHint()) {
        const link = document.querySelector('.site-nav a[href="auth.html"]');
        if (link) link.href = 'account.html';
    }

    const btn = document.querySelector('#logoutBtn');
    if (!btn) return;
    if (!adminAuthenticated() && !clientHint()) return;
    btn.hidden = false;
    btn.addEventListener('click', () => onLogout(btn));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNav, { once: true });
} else {
    initNav();
}
