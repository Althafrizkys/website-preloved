// Popup laporan: barang (halaman produk) dan pengguna (halaman chat).
const setupReportDialog = (prefix) => {
    const dialog = document.querySelector(`[data-${prefix}-dialog]`);
    if (!dialog) {
        return;
    }

    const open = () => {
        if (!dialog.open) {
            dialog.showModal();
        }
    };

    document.querySelectorAll(`[data-${prefix}-open]`).forEach((button) => button.addEventListener('click', () => {
        button.closest('details')?.removeAttribute('open');
        open();
    }));
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || (event.target instanceof Element && event.target.closest(`[data-${prefix}-close]`))) {
            dialog.close();
        }
    });

    if (dialog.dataset.autoOpen === 'true') {
        open();
    }
};

document.addEventListener('DOMContentLoaded', () => {
    setupReportDialog('report');
    setupReportDialog('user-report');
});
