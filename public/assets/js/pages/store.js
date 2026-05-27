import { apiGet, apiPost } from '../api.js';
import { $, setStatus } from '../dom.js';
import '../nav.js';

async function init() {
    await loadDrugs();
    $('#buyForm').addEventListener('submit', onBuy);
}

async function loadDrugs() {
    try {
        const res = await apiGet('get_filters');
        const select = $('#drug');
        for (const drug of res.data?.drugs ?? []) {
            const opt = document.createElement('option');
            opt.value = drug.id;
            opt.textContent = drug.name;
            select.appendChild(opt);
        }
    } catch (err) {
        setStatus($('#status'), `Eroare la incarcarea drogurilor: ${err.message}`, 'error');
    }
}

async function onBuy(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const submitter = form.querySelector('button[type="submit"]');
    submitter.disabled = true;
    setStatus($('#status'), 'Se proceseaza comanda...', 'info');

    const data = {};
    for (const [k, v] of new FormData(form).entries()) {
        data[k] = typeof v === 'string' ? v.trim() : v;
    }
    data.drug_id = Number(data.drug_id);
    data.quantity = Number(data.quantity);

    try {
        const res = await apiPost('buy_drug', data);
        setStatus($('#status'), res.message || 'Comanda plasata.', 'success');
        form.reset();
    } catch (err) {
        setStatus($('#status'), err.message, 'error');
    } finally {
        submitter.disabled = false;
    }
}

init();
