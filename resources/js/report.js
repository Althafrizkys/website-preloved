// Popup pilihan alasan: laporan barang (halaman produk), laporan pengguna (halaman chat), dan pembatalan pesanan.
const setupReasonDialog = (prefix) => {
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
    setupReasonDialog('report');
    setupReasonDialog('user-report');
    setupReasonDialog('cancel');

    // Alasan "Lainnya" wajib ditulis sebelum pesanan bisa dibatalkan.
    const cancelForm = document.querySelector('[data-cancel-dialog] form');
    cancelForm?.addEventListener('change', () => {
        cancelForm.elements.cancel_note.required = cancelForm.elements.cancel_reason.value === 'lainnya';
    });
});
