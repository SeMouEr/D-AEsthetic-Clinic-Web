import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';
import bookingWizard from './bookingWizard';
import seamlessTable from './seamlessTable';
import bookingCreateForm from './bookingCreateForm';
import './imageCompression';
import { initializeCustomSelects } from './customSelect';
import { registerMoneyDirective, setupGlobalCurrencyInputs } from './currencyMask';
import { initializeLazyLoading } from './lazyLoad';

window.Alpine = Alpine;
window.ApexCharts = ApexCharts;
Alpine.data('bookingWizard', bookingWizard);
Alpine.data('seamlessTable', seamlessTable);
Alpine.data('bookingCreateForm', bookingCreateForm);
Alpine.store('rewardRedemption', {
    open: false,
    loading: false,
    reward: { id: null, title: '', points: 0, validity: '', image: '' },
    userPoints: 0,

    openFor(reward) {
        this.reward = reward;
        this.loading = false;
        this.open = true;
    },

    close() {
        if (!this.loading) {
            this.open = false;
        }
    },

    submit(form) {
        if (this.loading || !form) {
            return;
        }

        this.loading = true;
        form.requestSubmit();
    },
});
Alpine.data('actionDialog', () => ({
    open: false,
    kind: 'alert',
    get type() { return this.kind; },
    set type(val) { this.kind = val; },
    variant: 'primary',
    icon: '',
    title: '',
    message: '',
    submessage: '',
    confirmText: '',
    cancelText: 'Batal',
    inputValue: '',
    inputPlaceholder: '',
    pendingForm: null,
    onAccept: null,
    onCancel: null,

    init() {
        document.addEventListener('submit', (event) => {
            const form = event.target.closest('form[data-confirm]');

            if (!form || form.dataset.confirmed === 'true') {
                if (form?.dataset.confirmed === 'true') {
                    delete form.dataset.confirmed;
                }

                return;
            }

            event.preventDefault();
            const variant = form.dataset.confirmVariant || 'primary';
            this.openConfirm({
                title: form.dataset.confirmTitle || (variant === 'danger' ? 'Hapus Data?' : 'Konfirmasi Aksi'),
                message: form.dataset.confirm,
                submessage: form.dataset.confirmSubmessage || (variant === 'danger' ? 'Data yang dihapus tidak dapat digunakan kembali.' : ''),
                confirmText: form.dataset.confirmBtn || (variant === 'danger' ? 'Hapus' : 'Lanjutkan'),
                cancelText: form.dataset.confirmCancel || 'Batal',
                variant: variant,
                icon: form.dataset.confirmIcon || null,
                form,
            });
        });
    },

    openAlert(detail = {}) {
        this.kind = 'alert';
        this.variant = detail.variant || 'primary';
        this.icon = detail.icon || null;
        this.title = detail.title || 'Informasi';
        this.message = detail.message || '';
        this.submessage = detail.submessage || '';
        this.confirmText = detail.confirmText || 'Mengerti';
        this.pendingForm = null;
        this.onAccept = detail.onAccept || null;
        this.open = true;
    },

    openConfirm(detail = {}) {
        const variant = detail.variant || 'primary';
        this.kind = 'confirm';
        this.variant = variant;
        this.icon = detail.icon || null;
        this.title = detail.title || (variant === 'danger' ? 'Hapus Data?' : 'Konfirmasi Aksi');
        this.message = detail.message || 'Apakah Anda yakin ingin melanjutkan aksi ini?';
        this.submessage = detail.submessage || (variant === 'danger' ? 'Data yang dihapus tidak dapat digunakan kembali.' : '');
        this.confirmText = detail.confirmText || (variant === 'danger' ? 'Hapus' : 'Lanjutkan');
        this.cancelText = detail.cancelText || 'Batal';
        this.pendingForm = detail.form || null;
        this.onAccept = detail.onAccept || null;
        this.onCancel = detail.onCancel || null;
        this.open = true;
    },

    accept() {
        const form = this.pendingForm;
        const cb = this.onAccept;
        this.open = false;
        this.pendingForm = null;
        this.onAccept = null;

        if (cb && typeof cb === 'function') {
            cb();
        } else if (form) {
            form.dataset.confirmed = 'true';
            form.requestSubmit();
        }
    },

    confirm() {
        this.accept();
    },

    cancel() {
        const cb = this.onCancel;
        this.open = false;
        this.pendingForm = null;
        this.onCancel = null;
        if (cb && typeof cb === 'function') {
            cb();
        }
    },
}));

window.alert = (message) => {
    window.dispatchEvent(new CustomEvent('app-alert', {
        detail: { message: String(message), title: 'Informasi' },
    }));
};
registerMoneyDirective(Alpine);
Alpine.start();
initializeCustomSelects();

// Global: disable mouse-wheel & arrow-key stepping on numeric inputs (direct typing only)
document.addEventListener('wheel', () => {
    const active = document.activeElement;
    if (active instanceof HTMLInputElement && active.type === 'number') {
        active.blur();
    }
}, { passive: true });

document.addEventListener('keydown', (event) => {
    if ((event.key === 'ArrowUp' || event.key === 'ArrowDown') &&
        event.target instanceof HTMLInputElement &&
        event.target.type === 'number') {
        event.preventDefault();
    }
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        setupGlobalCurrencyInputs();
        initializeLazyLoading();
    });
} else {
    setupGlobalCurrencyInputs();
    initializeLazyLoading();
}
