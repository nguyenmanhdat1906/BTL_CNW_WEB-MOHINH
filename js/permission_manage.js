document.querySelectorAll('[data-auto-submit]').forEach((select) => {
    select.addEventListener('change', () => {
        if (select.value) select.form.submit();
    });
});
