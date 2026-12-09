// Popup "Laporkan barang" di halaman produk.
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.querySelector('[data-report-dialog]');
    if (!dialog) {
        return;
    }

    const open = () => {
        if (!dialog.open) {
            dialog.showModal();
        }
    };

    document.querySelectorAll('[data-report-open]').forEach((button) => button.addEventListener('click', open));
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || (event.target instanceof Element && event.target.closest('[data-report-close]'))) {
            dialog.close();
        }
    });

    if (dialog.dataset.autoOpen === 'true') {
        open();
    }
});
