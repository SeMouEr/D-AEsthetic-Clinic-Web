/**
 * D'Aesthetic Clinic — Global Currency & Thousand Dot Formatter
 * Automatically formats every price, nominal, and currency input with dots every 3 digits (e.g. 10.000, 350.000, 1.000.000).
 */

export function formatCurrencyValue(val) {
    if (val === null || val === undefined || val === '') return '';
    let str = String(val).trim();
    // If incoming value is database decimal (e.g. "150000.00" or "50000.0"), drop decimal cents
    if (/^\d+\.\d{1,2}$/.test(str)) {
        str = str.split('.')[0];
    }
    const digits = str.replace(/\D/g, '');
    if (!digits) return '';
    return new Intl.NumberFormat('id-ID').format(Number(digits));
}

export function parseCurrencyValue(val) {
    if (!val && val !== 0) return 0;
    let str = String(val).trim();
    if (/^\d+\.\d{1,2}$/.test(str)) {
        str = str.split('.')[0];
    }
    const digits = str.replace(/\D/g, '');
    return digits ? parseInt(digits, 10) : 0;
}

export function registerMoneyDirective(Alpine) {
    Alpine.directive('money', (el, { expression }, { Alpine, evaluateLater, effect }) => {
        el.setAttribute('inputmode', 'numeric');

        let isInternalUpdate = false;
        const getModel = expression ? evaluateLater(expression) : null;

        function updateDisplay(rawVal) {
            if (rawVal === null || rawVal === undefined || rawVal === '') {
                if (el.value !== '') el.value = '';
                return;
            }
            const raw = parseCurrencyValue(rawVal);
            const formatted = raw > 0 ? formatCurrencyValue(raw) : (rawVal === 0 || rawVal === '0' ? '0' : '');
            if (el.value !== formatted) {
                el.value = formatted;
            }
        }

        // Real-time input formatter with cursor stabilization
        el.addEventListener('input', () => {
            isInternalUpdate = true;
            const cursor = el.selectionStart;
            const oldLength = el.value.length;
            const raw = parseCurrencyValue(el.value);
            const formatted = raw > 0 ? formatCurrencyValue(raw) : (el.value === '0' ? '0' : '');

            el.value = formatted;

            const newLength = formatted.length;
            const newCursor = Math.max(0, cursor + (newLength - oldLength));
            try {
                el.setSelectionRange(newCursor, newCursor);
            } catch (e) {
                // Ignore for inputs that do not support setSelectionRange
            }

            if (expression) {
                try {
                    Alpine.$data(el)[expression] = raw;
                } catch (e) {
                    // Fallback if expression is nested or complex
                }
            }

            el.dispatchEvent(new CustomEvent('money-change', { detail: { value: raw, formatted } }));

            queueMicrotask(() => {
                isInternalUpdate = false;
            });
        });

        // Sync with external Alpine state changes
        if (getModel) {
            effect(() => {
                getModel((val) => {
                    if (!isInternalUpdate) {
                        updateDisplay(val);
                    }
                });
            });
        } else if (el.value) {
            updateDisplay(el.value);
        }
    });
}

export function setupGlobalCurrencyInputs() {
    document.querySelectorAll('[data-currency-input], [data-price-input]').forEach((input) => {
        if (input.dataset.currencyMasked === 'true') return;
        input.dataset.currencyMasked = 'true';
        input.setAttribute('inputmode', 'numeric');

        if (input.value) {
            input.value = formatCurrencyValue(input.value);
        }

        input.addEventListener('input', () => {
            const cursor = input.selectionStart;
            const oldLength = input.value.length;
            const raw = parseCurrencyValue(input.value);
            const formatted = raw > 0 ? formatCurrencyValue(raw) : (input.value === '0' ? '0' : '');
            input.value = formatted;
            const newLength = formatted.length;
            const newCursor = Math.max(0, cursor + (newLength - oldLength));
            try {
                input.setSelectionRange(newCursor, newCursor);
            } catch (e) {
                // Ignore
            }
        });
    });
}

// Global submit unmasker via capture phase on document
if (typeof document !== 'undefined') {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form || !form.querySelectorAll) return;

        const inputs = form.querySelectorAll('[data-currency-input], [data-price-input], [x-money]');
        inputs.forEach((input) => {
            const raw = parseCurrencyValue(input.value);
            input.value = raw > 0 ? String(raw) : (input.value === '0' ? '0' : '');
        });

        // Re-mask formatted dots after submission serialize or in case submission stayed on page
        setTimeout(() => {
            inputs.forEach((input) => {
                if (input.value) {
                    input.value = formatCurrencyValue(input.value);
                }
            });
        }, 200);
    }, true);
}

// Make globally available on window object for Blade inline scripts
if (typeof window !== 'undefined') {
    window.formatCurrencyValue = formatCurrencyValue;
    window.formatPriceValue = formatCurrencyValue;
    window.parseCurrencyValue = parseCurrencyValue;
    window.setupGlobalCurrencyInputs = setupGlobalCurrencyInputs;
}
