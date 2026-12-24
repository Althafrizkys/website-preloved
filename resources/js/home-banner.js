// Banner Beranda. Geseran di HP dan touchpad memakai scroll bawaan browser; file ini menambah
// tombol panah, titik, tarik dengan mouse, dan geser otomatis (lamanya diatur di animations.css).

const DRAG_START = 6;
const DRAG_TO_MOVE = 45;

const setupBanner = (banner) => {
    const track = banner.querySelector('[data-banner-track]');
    const slides = [...banner.querySelectorAll('[data-banner-slide]')];
    const dots = [...banner.querySelectorAll('[data-banner-dot]')];
    const toggle = banner.querySelector('[data-banner-toggle]');
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    let active = 0;

    const markActive = (index) => {
        active = index;
        slides.forEach((slide, i) => slide.toggleAttribute('data-aktif', i === index));
        dots.forEach((dot, i) => dot.setAttribute('aria-current', String(i === index)));
    };

    const goTo = (index) => {
        track.scrollTo({
            left: ((index + slides.length) % slides.length) * track.clientWidth,
            behavior: calm.matches ? 'auto' : 'smooth',
        });
    };

    track.addEventListener('scroll', () => {
        const index = Math.min(slides.length - 1, Math.max(0, Math.round(track.scrollLeft / track.clientWidth)));

        if (index !== active) {
            markActive(index);
        }
    }, { passive: true });

    banner.querySelector('[data-banner-prev]').addEventListener('click', () => goTo(active - 1));
    banner.querySelector('[data-banner-next]').addEventListener('click', () => goTo(active + 1));

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => goTo(index));
        dot.addEventListener('animationend', () => goTo(active + 1));
    });

    toggle.addEventListener('click', () => {
        const running = banner.toggleAttribute('data-banner-berjalan');
        toggle.setAttribute('aria-label', running ? 'Hentikan geser otomatis' : 'Jalankan geser otomatis');
    });

    // Tarik dengan mouse. Sentuhan tidak ikut di sini karena sudah ditangani scroll bawaan.
    let drag = null;

    track.addEventListener('dragstart', (event) => event.preventDefault());
    track.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'mouse' && event.button === 0) {
            drag = { x: event.clientX, left: track.scrollLeft, from: active, moved: false };
        }
    });

    window.addEventListener('pointermove', (event) => {
        if (!drag) {
            return;
        }

        const distance = event.clientX - drag.x;

        if (!drag.moved && Math.abs(distance) > DRAG_START) {
            drag.moved = true;
            track.style.scrollSnapType = 'none';
        }

        if (drag.moved) {
            track.scrollLeft = drag.left - distance;
        }
    });

    const endDrag = (event) => {
        if (!drag) {
            return;
        }

        const { x, from, moved } = drag;
        drag = null;

        if (!moved) {
            return;
        }

        const distance = event.clientX - x;
        const step = Math.abs(distance) < DRAG_TO_MOVE ? 0 : -Math.sign(distance);
        const target = Math.min(slides.length - 1, Math.max(0, from + step));

        // Melepas mouse di atas tombol sesudah menarik tidak boleh dianggap klik.
        const blockClick = (click) => {
            click.preventDefault();
            click.stopPropagation();
        };
        track.addEventListener('click', blockClick, { capture: true, once: true });
        setTimeout(() => track.removeEventListener('click', blockClick, { capture: true }));

        const restoreSnap = () => {
            if (!drag) {
                track.style.scrollSnapType = '';
            }
        };

        if (Math.abs(track.scrollLeft - target * track.clientWidth) < 1) {
            restoreSnap();
            return;
        }

        track.addEventListener('scrollend', restoreSnap, { once: true });
        setTimeout(restoreSnap, 900); // Safari lama belum punya "scrollend".
        goTo(target);
    };

    window.addEventListener('pointerup', endDrag);
    window.addEventListener('pointercancel', endDrag);

    // Lebar berubah (HP diputar): tetap di slide yang sama. Tinggi saja yang berubah (bilah alamat HP) diabaikan.
    let width = track.clientWidth;
    window.addEventListener('resize', () => {
        if (track.clientWidth === width) {
            return;
        }

        width = track.clientWidth;
        track.scrollTo({ left: active * track.clientWidth, behavior: 'auto' });
    });

    banner.setAttribute('data-banner-siap', '');
    banner.setAttribute('data-banner-berjalan', '');
};

document.querySelectorAll('[data-banner]').forEach(setupBanner);
