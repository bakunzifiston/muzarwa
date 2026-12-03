const sidebar = document.getElementById('adminSidebar');
const sidebarToggle = document.getElementById('sidebarToggle');

if (sidebar && sidebarToggle) {
    sidebarToggle.addEventListener('click', () => {
        sidebar.classList.toggle('is-open');
    });
}

// ── Multi-select delete ────────────────────────────────────────────────────
// Row checkboxes carry data-bulk-item="<resource>" and point at the bulk form via
// the `form` attribute, so they work even though the form sits outside the table.
const bulkItems = (resource) => document.querySelectorAll(`input[data-bulk-item="${resource}"]`);

function refreshBulk(resource) {
    const items = [...bulkItems(resource)];
    const checked = items.filter((item) => item.checked);
    const form = document.querySelector(`form[data-bulk-form="${resource}"]`);
    const all = document.querySelector(`input[data-bulk-all="${resource}"]`);

    if (form) {
        form.hidden = checked.length === 0;
        const count = form.querySelector('[data-bulk-count]');
        if (count) count.textContent = checked.length;
    }

    if (all) {
        all.checked = items.length > 0 && checked.length === items.length;
        all.indeterminate = checked.length > 0 && checked.length < items.length;
    }
}

document.addEventListener('change', (event) => {
    const target = event.target;
    if (!(target instanceof HTMLInputElement)) return;

    if (target.dataset.bulkAll) {
        bulkItems(target.dataset.bulkAll).forEach((item) => { item.checked = target.checked; });
        refreshBulk(target.dataset.bulkAll);
    } else if (target.dataset.bulkItem) {
        refreshBulk(target.dataset.bulkItem);
    }
});

document.addEventListener('click', (event) => {
    const clear = event.target instanceof Element ? event.target.closest('[data-bulk-clear]') : null;
    if (!clear) return;
    const resource = clear.closest('form[data-bulk-form]').dataset.bulkForm;
    bulkItems(resource).forEach((item) => { item.checked = false; });
    refreshBulk(resource);
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.bulkForm) return;

    const count = [...bulkItems(form.dataset.bulkForm)].filter((item) => item.checked).length;
    const noun = form.dataset.noun || 'record';
    if (count === 0 || !confirm(`Delete ${count} selected ${noun}${count === 1 ? '' : 's'}? This cannot be undone.`)) {
        event.preventDefault();
    }
});

// Restore state after back/forward navigation re-fills the checkboxes.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-bulk-form]').forEach((form) => refreshBulk(form.dataset.bulkForm));
});
