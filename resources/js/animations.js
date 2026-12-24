// Pemicu animasi. Bentuk dan lamanya diatur di resources/css/animations.css.

/** Putar ulang animasi dari awal, juga saat tombolnya ditekan berkali-kali. */
export const playAnimation = (element, className) => {
    if (!element) {
        return;
    }

    element.classList.remove(className);
    void element.getBoundingClientRect();
    element.classList.add(className);
    element.addEventListener('animationend', () => element.classList.remove(className), { once: true });
};

/** Geser isi yang baru tampil. direction 1 = masuk dari kanan, -1 = dari kiri. */
export const slideIn = (element, direction = 1) => {
    element?.style.setProperty('--arah-geser', `${direction * 1.25}rem`);
    playAnimation(element, 'animasi-geser');
};

// Safari di iPhone baru menjalankan gaya :active kalau halaman punya pendengar sentuhan.
document.addEventListener('touchstart', () => {}, { passive: true });

document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement && event.target.matches('[data-product-cart-form]')) {
        playAnimation(event.target.querySelector('button[type="submit"] svg'), 'animasi-pantul');
    }
});

// Foto kartu yang ditekan membesar menjadi foto di halaman barang. Dalam satu halaman hanya boleh ada satu foto
// bernama "foto-barang", jadi nama di foto lain dilepas dulu.
document.addEventListener('click', (event) => {
    const photo = event.target instanceof Element ? event.target.closest('a[href]')?.querySelector('[data-product-photo]') : null;

    if (photo) {
        document.querySelectorAll('[data-product-photo]').forEach((other) => {
            other.style.viewTransitionName = other === photo ? 'foto-barang' : '';
        });
    }
});

// Menambah ke keranjang memuat ulang halaman, jadi angka lamanya diingat supaya badge memantul saat bertambah.
document.addEventListener('DOMContentLoaded', () => {
    const badges = document.querySelectorAll('[data-cart-badge]');
    const count = parseInt(badges[0]?.textContent ?? '0', 10);

    try {
        const previous = sessionStorage.getItem('seklov-cart-count');
        sessionStorage.setItem('seklov-cart-count', String(count));

        if (previous !== null && count > Number(previous)) {
            badges.forEach((badge) => playAnimation(badge, 'animasi-pantul'));
        }
    } catch (error) {
        // Penyimpanan browser diblokir: badge tetap tampil tanpa animasi.
    }
});
