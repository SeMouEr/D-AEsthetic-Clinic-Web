const CUSTOM_SELECT_SELECTOR = 'select:not([multiple]):not([data-native-select])';

function closeAllCustomSelects(except = null) {
    document.querySelectorAll('[data-custom-select].is-open').forEach((wrapper) => {
        if (wrapper !== except) {
            wrapper.classList.remove('is-open');
            wrapper.querySelector('[data-custom-select-trigger]')?.setAttribute('aria-expanded', 'false');
        }
    });
}

function buildCustomSelect(select) {
    if (select.dataset.customized === 'true') {
        return;
    }

    const wrapper = document.createElement('div');
    wrapper.className = 'custom-select-wrapper';
    wrapper.dataset.customSelect = 'true';
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);
    select.dataset.customized = 'true';
    select.classList.add('custom-select-native');

    const parent = wrapper.parentElement;
    if (parent) {
        [...parent.children].forEach((child) => {
            if (
                child !== wrapper
                && child.classList?.contains('pointer-events-none')
                && [...child.classList].some((cls) => cls === 'right-0' || cls.startsWith('right-') || cls.includes(':right-'))
            ) {
                child.classList.add('hidden');
            }
        });
    }

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'custom-select-trigger';
    trigger.dataset.customSelectTrigger = 'true';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', `${select.id || `select-${Math.random().toString(36).slice(2)}`}-options`);
    trigger.disabled = select.disabled;
    trigger.appendChild(document.createElement('span'));

    const chevron = document.createElement('span');
    chevron.className = 'custom-select-chevron';
    chevron.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>';
    trigger.appendChild(chevron);

    const panel = document.createElement('div');
    panel.className = 'custom-select-panel';
    panel.dataset.customSelectPanel = 'true';
    panel.id = trigger.getAttribute('aria-controls');
    panel.setAttribute('role', 'listbox');

    const updateCustomSelect = () => {
        const selectedOption = select.options[select.selectedIndex];
        trigger.firstElementChild.textContent = selectedOption?.textContent.trim() || 'Pilih salah satu...';
        trigger.classList.toggle('is-placeholder', !selectedOption || selectedOption.value === '');
        panel.querySelectorAll('.custom-select-option').forEach((optionButton) => {
            const isSelected = optionButton.dataset.value === select.value;
            optionButton.classList.toggle('is-selected', isSelected);
            optionButton.setAttribute('aria-selected', isSelected ? 'true' : 'false');
        });
    };

    [...select.options].forEach((option, index) => {
        const optionButton = document.createElement('button');
        optionButton.type = 'button';
        optionButton.className = 'custom-select-option';
        optionButton.dataset.value = option.value;
        optionButton.dataset.index = String(index);
        optionButton.setAttribute('role', 'option');
        optionButton.textContent = option.textContent.trim();
        optionButton.disabled = option.disabled;
        optionButton.addEventListener('click', () => {
            if (optionButton.disabled) return;
            select.value = option.value;
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
            updateCustomSelect();
            closeAllCustomSelects();
        });
        panel.appendChild(optionButton);
    });

    wrapper.append(trigger, panel);
    trigger.addEventListener('click', () => {
        const isOpen = wrapper.classList.toggle('is-open');
        closeAllCustomSelects(isOpen ? wrapper : null);
        trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    trigger.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllCustomSelects();
            trigger.focus();
        }
    });
    select.addEventListener('change', updateCustomSelect);
    select.addEventListener('input', updateCustomSelect);
    new MutationObserver(updateCustomSelect).observe(select, { attributes: true, subtree: true });
    window.setInterval(updateCustomSelect, 300);
    updateCustomSelect();
}

export function initializeCustomSelects(root = document) {
    root.querySelectorAll(CUSTOM_SELECT_SELECTOR).forEach(buildCustomSelect);
}

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-custom-select]')) closeAllCustomSelects();
});
