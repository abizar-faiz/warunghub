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
