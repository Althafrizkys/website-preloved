import { playAnimation } from './animations';

// Tombol hati (favorit) di halaman produk: simpan tanpa memuat ulang halaman.
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-favorite-form]') || !window.axios) {
        return;
    }

    event.preventDefault();
    const button = form.querySelector('button[aria-pressed]');
    const count = form.querySelector('[data-favorite-count]');
    button?.setAttribute('disabled', '');

    try {
        const { data } = await window.axios.post(form.action, {}, { headers: { Accept: 'application/json' } });
        const label = data.favorited ? 'Hapus dari favorit' : 'Simpan ke favorit';
        button?.setAttribute('aria-pressed', String(data.favorited));
        button?.setAttribute('aria-label', label);
        button?.setAttribute('title', label);
        button?.classList.toggle('bg-[#f3f8f5]', !data.favorited);
        button?.classList.toggle('text-[#5b6770]', !data.favorited);
        button?.classList.toggle('hover:text-[#d6455d]', !data.favorited);
        playAnimation(button?.querySelector('svg'), 'animasi-pantul');
        if (count) {
            count.textContent = String(data.count);
        }
    } catch (error) {
        form.submit();
    } finally {
        button?.removeAttribute('disabled');
    }
});
