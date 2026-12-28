const sidebarToggle = document.querySelector('[data-sidebar-toggle]');

sidebarToggle?.addEventListener('click', () => {
    const isHidden = document.getElementById('sidebar-menu').classList.toggle('hidden');
    sidebarToggle.setAttribute('aria-expanded', String(!isHidden));
});

document.addEventListener('submit', (event) => {
    const message = event.submitter?.dataset.confirm ?? event.target.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

const statusFields = document.querySelectorAll('[data-visible-for-status]');

if (statusFields.length > 0) {
    const statusSelect = document.getElementById('status_event');

    const syncStatusFields = () => {
        statusFields.forEach((field) => {
            const isNeeded = field.dataset.visibleForStatus === statusSelect.value;
            field.hidden = !isNeeded;
            field.querySelector('textarea').required = isNeeded;
        });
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
