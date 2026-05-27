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
    localStorage.removeItem('client');
}

async function onLogout(btn) {
    btn.disabled = true;
    // Both admin_logout and client_logout call session_destroy(), so a single
    // call clears the whole server session; pick whichever role is local.
    const action = adminAuthenticated() ? 'admin_logout' : 'client_logout';
    try {
        await apiPost(action);
    } catch {
        // Session may already be gone server-side; we still clear locally below.
    }
    clearLocalAuth();
    location.href = 'index.html';
}

export function initNav() {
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
