document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const link = event.target.closest('[data-confirm]');
    if (link && !window.confirm(link.dataset.confirm)) {
        event.preventDefault();
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.matches('[data-confirm-submit]') && !window.confirm(form.dataset.confirmSubmit)) {
        event.preventDefault();
    }
});
