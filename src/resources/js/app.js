const sidebar = document.querySelector('[data-drawer]');
const drawerToggle = document.querySelector('[data-drawer-toggle]');

if (sidebar && drawerToggle) {
    const backdrop = document.querySelector('[data-drawer-backdrop]');
    const content = document.querySelector('[data-drawer-content]');
    const closeButton = sidebar.querySelector('[data-drawer-close]');

    const setDrawer = (isOpen) => {
        sidebar.dataset.drawer = isOpen ? 'terbuka' : 'tertutup';
        drawerToggle.setAttribute('aria-expanded', String(isOpen));
        backdrop.hidden = !isOpen;
        document.documentElement.classList.toggle('overflow-hidden', isOpen);
        content?.toggleAttribute('inert', isOpen);

        if (isOpen) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
            closeButton.focus();
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
        }
    };

    const closeDrawer = () => {
        setDrawer(false);
        drawerToggle.focus();
    };

    drawerToggle.hidden = false;
    drawerToggle.addEventListener('click', () => setDrawer(true));
    closeButton.addEventListener('click', closeDrawer);
    backdrop.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', (event) => {
        if (sidebar.dataset.drawer !== 'terbuka') {
            return;
        }

        if (event.key === 'Escape') {
            closeDrawer();
        } else if (event.key === 'Tab') {
            const items = [...sidebar.querySelectorAll('a[href], button')];
            const edge = event.shiftKey ? items[0] : items.at(-1);

            if (document.activeElement === edge || !sidebar.contains(document.activeElement)) {
                event.preventDefault();
                (event.shiftKey ? items.at(-1) : items[0]).focus();
            }
        }
    });

    window.matchMedia('(min-width: 64rem)').addEventListener('change', (query) => {
        if (query.matches) {
            setDrawer(false);
        }
    });
}

document.addEventListener('submit', (event) => {
    const message = event.submitter?.dataset.confirm ?? event.target.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

const statusFields = document.querySelectorAll('[data-visible-for-status]');

if (statusFields.length > 0) {
    const statusSelect = document.getElementById('status_event');
    const statusButton = document.querySelector('[data-confirm-dibatalkan]');

    const syncStatusFields = () => {
        statusFields.forEach((field) => {
            const isNeeded = field.dataset.visibleForStatus === statusSelect.value;
            field.hidden = !isNeeded;
            field.querySelector('textarea').required = isNeeded;
        });

        // Tombol berwarna merah selama punya data-confirm.
        if (statusSelect.value === 'dibatalkan') {
            statusButton.dataset.confirm = statusButton.dataset.confirmDibatalkan;
        } else {
            delete statusButton.dataset.confirm;
        }
    };

    statusSelect.addEventListener('change', syncStatusFields);
    syncStatusFields();
}

const eventSummaries = document.querySelectorAll('[data-event-summary]');

if (eventSummaries.length > 0) {
    const eventSelect = document.getElementById('id_event');

    const syncEventSummary = () => {
        eventSummaries.forEach((summary) => {
            summary.hidden = summary.dataset.eventSummary !== eventSelect.value;
        });
    };

    eventSelect.addEventListener('change', syncEventSummary);
    syncEventSummary();
}

const totalVisitors = document.getElementById('total_pengunjung');

if (totalVisitors) {
    const visitorInputs = ['pengunjung_domestik', 'pengunjung_mancanegara'].map((id) => document.getElementById(id));

    const syncTotalVisitors = () => {
        const isCalculated = visitorInputs.every((input) => input.value !== '');

        if (isCalculated) {
            totalVisitors.value = visitorInputs.reduce((sum, input) => sum + Number(input.value), 0);
        } else if (totalVisitors.readOnly) {
            totalVisitors.value = '';
        }

        totalVisitors.readOnly = isCalculated;
    };

    visitorInputs.forEach((input) => input.addEventListener('input', syncTotalVisitors));
    syncTotalVisitors();
}
