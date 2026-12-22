// Pengganti onsubmit/onchange di HTML, yang diblokir oleh Content-Security-Policy.

// <form data-confirm="..."> menanyakan dulu sebelum dikirim.
document.addEventListener('submit', (event) => {
    const message = event.target instanceof HTMLFormElement ? event.target.dataset.confirm : null;

    if (message && !window.confirm(message)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
});

// <select data-auto-submit> atau <form data-auto-submit="radio"> langsung dikirim saat pilihannya berubah.
document.addEventListener('change', (event) => {
    const field = event.target;

    if (field instanceof HTMLSelectElement && field.matches('[data-auto-submit]')) {
        field.form?.submit();
    } else if (field instanceof HTMLInputElement && field.type === 'radio') {
        field.closest('form[data-auto-submit="radio"]')?.submit();
    }
});
