// Ganti isi tab di tempat: halaman tidak dimuat ulang dan posisi layar tetap.
//
// Cara pakai di Blade:
//   <nav data-swap-region="tab"> <a href="..." data-swap-link>...</a> </nav>
//   <div data-swap-region="isi" data-swap-content> isi tab </div>
// Tautannya tetap alamat biasa, jadi tanpa JavaScript (atau saat gagal) halaman terbuka seperti biasa.
import { slideIn } from './animations';

const PAGINATION = '[data-swap-region] nav[aria-label="Navigasi halaman"] a[href]';
let request = null;

const regions = (root) => new Map([...root.querySelectorAll('[data-swap-region]')].map((region) => [region.dataset.swapRegion, region]));
const activeLinks = (root) => [...root.querySelectorAll('[data-swap-link]')]
    .map((link) => link.matches('[aria-current], [aria-selected="true"]'));

const replaceContent = (current, next) => {
    // Isi baru yang lebih pendek tidak boleh membuat layar meloncat, jadi tingginya ditahan seperlunya.
    const content = document.querySelector('[data-swap-content]');
    const bottomSpace = document.documentElement.scrollHeight - (window.scrollY + window.innerHeight);
    content.style.minHeight = `${Math.max(0, content.offsetHeight - bottomSpace)}px`;
    content.dataset.swapped = '';

    current.forEach((region, name) => region.replaceChildren(...next.get(name).childNodes));
};

const show = (current, next, direction) => {
    const content = document.querySelector('[data-swap-content]');
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (calm || !document.startViewTransition) {
        replaceContent(current, next);
        slideIn(content, direction);
        return Promise.resolve();
    }

    document.documentElement.style.setProperty('--arah-geser', `${direction * 1.25}rem`);
    content.style.viewTransitionName = 'isi-tab';
    const transition = document.startViewTransition(() => replaceContent(current, next));
    transition.ready.catch(() => {});
    transition.finished.finally(() => {
        content.style.viewTransitionName = '';
    });

    return transition.updateCallbackDone;
};

const swap = async (url, { push = true, toTop = false } = {}) => {
    request?.abort();
    request = new AbortController();
    const { signal } = request;
    const current = regions(document);
    const content = document.querySelector('[data-swap-content]');
    content.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(url, { signal, headers: { Accept: 'text/html' } });
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const next = regions(page);

        // Sesi habis, dialihkan ke login, atau error: buka alamatnya seperti tautan biasa.
        if (!response.ok || [...current.keys()].some((name) => !next.has(name))) {
            window.location.assign(url);
            return;
        }

        // Halaman notifikasi punya beberapa kelompok pilihan, jadi cari pilihan yang benar-benar berubah.
        const before = activeLinks(document);
        const after = activeLinks(page);
        const left = before.findIndex((active, index) => active && !after[index]);
        const chosen = after.findIndex((active, index) => active && !before[index]);
        const title = page.title;

        await show(current, next, chosen < left ? -1 : 1);
        if (signal.aborted) {
            return;
        }

        if (push) {
            window.history.pushState({ swap: true }, '', url);
        }
        document.title = title;

        const links = document.querySelectorAll('[data-swap-link]');
        const link = links[chosen >= 0 ? chosen : after.indexOf(true)];
        link?.scrollIntoView({ block: toTop ? 'center' : 'nearest', inline: 'center' });
        if (push) {
            link?.focus({ preventScroll: true });
        }
    } catch (error) {
        if (error.name !== 'AbortError') {
            window.location.assign(url);
        }
    } finally {
        if (!signal.aborted) {
            content.removeAttribute('aria-busy');
        }
    }
};

document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest(`a[data-swap-link], ${PAGINATION}`) : null;
    const plainClick = event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;

    if (!link || !plainClick || event.defaultPrevented || !document.querySelector('[data-swap-content]')) {
        return;
    }

    event.preventDefault();
    if (link.href === window.location.href) {
        return;
    }

    // Tandai alamat awal supaya tombol Kembali juga mengganti isi di tempat.
    window.history.replaceState({ swap: true }, '');
    swap(link.href, { toTop: !link.matches('[data-swap-link]') });
});

window.addEventListener('popstate', (event) => {
    if (event.state?.swap && document.querySelector('[data-swap-content]')) {
        swap(window.location.href, { push: false });
    }
});
