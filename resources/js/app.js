import { initializeTransactionForm, showTransactionSuccessNotice } from './transaksi.js';

const sidebar = document.querySelector('#sidebar');
const menuButton = document.querySelector('#mobileMenu');
const overlay = document.querySelector('#mobileOverlay');
const mobileBreakpoint = window.matchMedia('(max-width: 760px)');

if (sidebar && menuButton && overlay) {
    const setMenuState = (open, restoreFocus = false) => {
        sidebar.classList.toggle('open', open);
        overlay.classList.toggle('show', open && mobileBreakpoint.matches);
        menuButton.setAttribute('aria-expanded', String(open));
        menuButton.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        sidebar.inert = mobileBreakpoint.matches && !open;

        if (open) {
            sidebar.querySelector('.nav-item')?.focus();
        } else if (restoreFocus) {
            menuButton.focus();
        }
    };

    const adaptToViewport = () => {
        if (!mobileBreakpoint.matches) {
            sidebar.inert = false;
            overlay.classList.remove('show');
            sidebar.classList.remove('open');
            menuButton.setAttribute('aria-expanded', 'false');
        } else {
            sidebar.inert = !sidebar.classList.contains('open');
        }
    };

    menuButton.addEventListener('click', () => setMenuState(true));
    overlay.addEventListener('click', () => setMenuState(false, true));
    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (mobileBreakpoint.matches) setMenuState(false);
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('open')) {
            setMenuState(false, true);
        }
    });
    mobileBreakpoint.addEventListener('change', adaptToViewport);
    adaptToViewport();
}

const confirmationDialog = document.querySelector('#confirm-dialog');
if (confirmationDialog) {
    const title = confirmationDialog.querySelector('#confirm-dialog-title');
    const message = confirmationDialog.querySelector('#confirm-dialog-message');
    const accept = confirmationDialog.querySelector('[data-confirm-accept]');
    const cancel = confirmationDialog.querySelector('[data-confirm-cancel]');
    let activeForm = null;
    let activeSubmitter = null;

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmApproved === 'true') {
                delete form.dataset.confirmApproved;
                return;
            }

            event.preventDefault();
            if (typeof confirmationDialog.showModal !== 'function') {
                if (window.confirm(form.dataset.confirmMessage || 'Lanjutkan tindakan ini?')) {
                    form.requestSubmit(event.submitter);
                }
                return;
            }

            activeForm = form;
            activeSubmitter = event.submitter;
            title.textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
            message.textContent = form.dataset.confirmMessage || 'Apakah Anda yakin ingin melanjutkan?';
            confirmationDialog.showModal();
            cancel.focus();
        });
    });

    const clearConfirmation = () => {
        activeForm = null;
        activeSubmitter = null;
    };
    cancel.addEventListener('click', () => {
        clearConfirmation();
        confirmationDialog.close();
    });
    confirmationDialog.addEventListener('cancel', clearConfirmation);
    accept.addEventListener('click', () => {
        if (!activeForm) return;
        const form = activeForm;
        const submitter = activeSubmitter;
        activeForm = null;
        activeSubmitter = null;
        confirmationDialog.close();
        form.dataset.confirmApproved = 'true';
        form.requestSubmit(submitter);
        if (form.dataset.confirmApproved === 'true') delete form.dataset.confirmApproved;
    });
}

showTransactionSuccessNotice(document, window.location.pathname, window.sessionStorage);
initializeTransactionForm(document);
