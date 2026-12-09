// Modal boost di halaman produk (hanya untuk pemilik barang).
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.querySelector('[data-boost-dialog]');
    if (!dialog) {
        return;
    }

    const open = () => {
        if (!dialog.open) {
            dialog.showModal();
        }
    };

    document.querySelectorAll('[data-boost-open]').forEach((button) => button.addEventListener('click', open));

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || (event.target instanceof Element && event.target.closest('[data-boost-close]'))) {
            dialog.close();
        }
    });

    // Perbarui tanggal selesai dan teks tombol saat paket diganti.
    dialog.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || !input.matches('[data-boost-days]')) {
            return;
        }
        dialog.querySelector('[data-boost-ends-label]').textContent = input.dataset.boostEnds;
        dialog.querySelector('[data-boost-days-label]').textContent = input.dataset.boostDays;
    });

    if (dialog.dataset.autoOpen === 'true') {
        open();
    }
});
