// script.js — Shared UI helpers for KayuWorks

function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    if (sidebar) sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('open');
}

function closeSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('open');
}

function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.add('open');
    }
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('open');
    }
}

function togglePassword(btn) {
    const wrap = btn.closest('.input-wrap');
    if (!wrap) return;
    const input = wrap.querySelector('input');
    if (!input) return;

    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');

    if (isPassword) {
        btn.innerHTML = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
    } else {
        btn.innerHTML = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    }
}

// Unified custom rehal price calculator (RM 1 per non-space character)
function calculateCustomPrice() {
    const sizeEl = document.getElementById('custom_size');
    const woodEl = document.getElementById('custom_wood');
    const textEl = document.getElementById('engraving_text');
    const displayEl = document.getElementById('display_price');
    const totalEl = document.getElementById('total_amount');

    if (!sizeEl || !woodEl || !textEl || !displayEl || !totalEl) return;

    const sizePrice = parseFloat(sizeEl.value) || 0;
    const woodPrice = parseFloat(woodEl.value) || 0;
    const letterCount = (textEl.value || '').replace(/\s+/g, '').length;
    const letterPrice = letterCount * 1;
    const total = sizePrice + woodPrice + letterPrice;

    displayEl.innerText = total.toFixed(2);
    totalEl.value = total.toFixed(2);
}

// Close drawers and modals with Escape key
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeSidebar();
        document.querySelectorAll('.modal-overlay.open').forEach(function (modal) {
            modal.classList.remove('open');
        });
    }
});
