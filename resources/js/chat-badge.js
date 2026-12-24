import { playAnimation } from './animations';

const badges = document.querySelectorAll('[data-chat-badge]');

if (badges.length) {
    const url = badges[0].closest('[data-unread-url]').dataset.unreadUrl;
    // Pesan di percakapan yang sedang terbuka langsung terbaca, jadi tidak ikut dihitung.
    const openConversation = document.querySelector('[data-chat-thread]')?.dataset.conversationId;
    const interval = 15000;
    let count = Number(badges[0].dataset.count);
    let timer = null;
    let checking = false;

    const show = (unread) => {
        badges.forEach((badge) => {
            badge.textContent = unread > 9 ? '9+' : String(unread);
            badge.classList.toggle('hidden', unread === 0);
            if (unread > count) playAnimation(badge, 'animasi-pantul');
        });
        count = unread;
    };

    const check = async () => {
        clearTimeout(timer);
        // Tab yang tidak terlihat berhenti mengecek; dilanjutkan oleh visibilitychange.
        if (checking || document.hidden) return;
        checking = true;
        try {
            const { data } = await window.axios.get(url, { params: { terbuka: openConversation } });
            show(data.unread_count);
            // Lonceng ikut diperbarui dari pengecekan yang sama (lihat notification.js).
            window.dispatchEvent(new CustomEvent('seklov:notifikasi', { detail: data.notification_count }));
        } catch (error) {
            // Sesi login sudah habis: berhenti. Gangguan lain dicoba lagi pada siklus berikutnya.
            if (error.response?.status === 401) return;
        } finally {
            checking = false;
        }
        timer = setTimeout(check, interval);
    };

    document.addEventListener('visibilitychange', check);
    // Tombol kembali bisa menampilkan halaman lama yang disimpan browser, dengan angka yang sudah usang.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted || performance.getEntriesByType('navigation')[0]?.type === 'back_forward') check();
    });
    timer = setTimeout(check, interval);
}
