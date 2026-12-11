/** Menggabungkan pencarian dan pilihan kode tiket di satu kolom. */
(function () {
    'use strict';

    const picker = document.getElementById('gate-ticket-picker');
    if (!picker) { return; }

    const select = document.getElementById('gate-ticket-select');
    const input = document.getElementById('gate-ticket-search');
    const popup = document.getElementById('gate-ticket-popup');
    const list = document.getElementById('gate-ticket-options');
    const notice = document.getElementById('gate-ticket-empty');
    const status = document.getElementById('gate-ticket-search-status');
    const tickets = [...select.options].slice(1);
    const visibleLimit = 50;
    let activeIndex = -1;

    function clearActiveOption() {
        list.children[activeIndex]?.setAttribute('aria-selected', 'false');
        input.removeAttribute('aria-activedescendant');
        activeIndex = -1;
    }

    function closeDropdown() {
        clearActiveOption();
        popup.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        status.textContent = '';
    }

    function filterTickets() {
        const query = select.value ? '' : input.value.trim().toUpperCase();
        const matches = tickets.filter((ticket) => ticket.value.includes(query));
        const options = matches.slice(0, visibleLimit).map((ticket, index) => {
            const option = document.createElement('li');
            option.id = `gate-ticket-option-${index}`;
            option.className = 'at-ticket-picker__option';
            option.dataset.code = ticket.value;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.textContent = ticket.textContent.trim();
            return option;
        });

        clearActiveOption();
        list.replaceChildren(...options);
        notice.textContent = 'Tidak ada kode yang cocok di pertandingan ini.';
        if (matches.length > visibleLimit) {
            notice.textContent = `Menampilkan ${visibleLimit} tiket. Ketik untuk mempersempit pencarian.`;
        }
        notice.hidden = matches.length > 0 && matches.length <= visibleLimit;
        status.textContent = notice.hidden ? `${matches.length} kode tiket tersedia.` : notice.textContent;
        popup.hidden = false;
        popup.scrollTop = 0;
        input.setAttribute('aria-expanded', 'true');
    }

    function openDropdown() {
        if (!popup.hidden) { return; }

        filterTickets();
        popup.scrollIntoView({ block: 'nearest' });
    }

    function moveActiveOption(direction) {
        openDropdown();
        if (!list.children.length) { return; }

        const lastIndex = list.children.length - 1;
        const nextIndex = activeIndex === -1 && direction === -1
            ? lastIndex
            : Math.max(0, Math.min(lastIndex, activeIndex + direction));

        clearActiveOption();
        activeIndex = nextIndex;
        const option = list.children[activeIndex];
        option.setAttribute('aria-selected', 'true');
        input.setAttribute('aria-activedescendant', option.id);
        option.scrollIntoView({ block: 'nearest' });
    }

    function chooseTicket(option) {
        select.value = option.dataset.code;
        input.value = select.value;
        input.setCustomValidity('');
        input.focus();
        closeDropdown();
    }

    input.addEventListener('focus', openDropdown);
    input.addEventListener('click', openDropdown);
    input.addEventListener('blur', closeDropdown);
    input.addEventListener('input', () => {
        select.value = '';
        input.setCustomValidity('');
        filterTickets();
    });

    input.addEventListener('keydown', (event) => {
        if (event.isComposing) { return; }

        switch (event.key) {
            case 'ArrowDown':
            case 'ArrowUp':
                event.preventDefault();
                moveActiveOption(event.key === 'ArrowDown' ? 1 : -1);
                break;
            case 'Enter':
                if (popup.hidden) { break; }
                event.preventDefault();
                if (activeIndex !== -1) { chooseTicket(list.children[activeIndex]); }
                break;
            case 'Escape':
                if (popup.hidden) { break; }
                event.preventDefault();
                event.stopPropagation();
                closeDropdown();
                break;
            case 'ArrowLeft':
            case 'ArrowRight':
            case 'Home':
            case 'End':
                clearActiveOption();
                break;
        }
    });

    list.addEventListener('mousedown', (event) => {
        if (event.target.closest('[role="option"]')) { event.preventDefault(); }
    });
    list.addEventListener('click', (event) => {
        const option = event.target.closest('[role="option"]');
        if (option) { chooseTicket(option); }
    });
    select.form.addEventListener('submit', (event) => {
        if (select.value) { return; }
        event.preventDefault();
        input.setCustomValidity('Pilih kode tiket dari daftar.');
        input.reportValidity();
    });

    select.required = false;
    document.getElementById('gate-ticket-fallback').hidden = true;
    input.value = select.value;
    input.disabled = false;
    picker.hidden = false;
})();
