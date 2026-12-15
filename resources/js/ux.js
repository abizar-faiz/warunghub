document.querySelectorAll('form').forEach(function (form) {
    if (form.hasAttribute('data-autosubmit')) {
        form.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', function () {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        });
    }

    form.addEventListener('submit', function () {
        const button = form.querySelector('[data-loading-label]');

        if (!button || button.disabled) {
            return;
        }

        button.dataset.defaultLabel = button.textContent;
        button.textContent = button.dataset.loadingLabel;
        button.disabled = true;
    });
});

// Restore submit controls when the browser returns a cached page.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-default-label]').forEach(button => {
        button.textContent = button.dataset.defaultLabel;
        button.disabled = false;
        delete button.dataset.defaultLabel;
    });
});

document.querySelectorAll('[data-popover]').forEach(panel => {
    document.addEventListener('click', event => {
        if (!panel.contains(event.target)) panel.open = false;
    });
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            panel.open = false;
            panel.querySelector('summary').focus();
        }
    });
});

document.querySelectorAll('.category-tabs input, [data-sort]').forEach(control => {
    control.addEventListener('change', () => control.form.requestSubmit());
});
const selectedTab = document.querySelector('.category-tabs input:checked')?.parentElement;
if (selectedTab) {
    const strip = selectedTab.parentElement;
    strip.scrollLeft = selectedTab.offsetLeft - strip.offsetLeft - 16;
}
