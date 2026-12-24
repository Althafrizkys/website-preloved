const thread = document.querySelector('[data-chat-thread]');
const form = document.querySelector('[data-chat-form]');

if (thread && form) {
    const messagesUrl = thread.dataset.messagesUrl;
    const myId = Number(thread.dataset.me);
    let lastId = Number(thread.dataset.lastId || 0);
    let offerState = thread.dataset.offerState || '';
    const isWishlist = thread.dataset.wishlist === 'true';
    const input = form.querySelector('input[name="message_text"]');
    const button = form.querySelector('button[type="submit"]');
    let polling = false;

    const scrollToBottom = () => { thread.scrollTop = thread.scrollHeight; };

    const formatTime = (iso) => {
        if (!iso) return '';
        return new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    };

    const appendMessage = (message) => {
        if (thread.querySelector(`[data-message-id="${message.message_id}"]`)) return;

        const mine = Number(message.sender_id) === myId;

        const row = document.createElement('div');
        row.className = `flex ${mine ? 'justify-end' : 'justify-start'}`;

        const wrap = document.createElement('div');
        wrap.className = 'w-fit max-w-[88%] sm:max-w-[75%]';
        wrap.dataset.messageId = message.message_id;

        // Gaya balon sama dengan yang dirender server di chat/_thread.blade.php.
        const bubble = document.createElement('div');
        bubble.className = mine
            ? 'rounded-[20px] rounded-br-[6px] bg-[#00523f] px-4 py-2.5 text-[14px] leading-6 text-white break-words whitespace-pre-line'
            : 'rounded-[20px] rounded-bl-[6px] border border-[#e1ece6] bg-[#f3f8f5] px-4 py-2.5 text-[14px] leading-6 text-[#1f2933] break-words whitespace-pre-line';
        bubble.textContent = message.message_text;

        const time = document.createElement('p');
        time.className = `mt-1 text-[11px] text-[#6b7a82] ${mine ? 'text-right' : ''}`;
        time.textContent = formatTime(message.sent_at);

        wrap.append(bubble, time);
        row.append(wrap);
        thread.append(row);

        lastId = Math.max(lastId, Number(message.message_id));
    };

    // Tawaran baru atau jawaban nego: ambil ulang isi chat tanpa menghapus pesan yang sedang diketik.
    const refreshThread = async () => {
        const { data } = await window.axios.get(window.location.href, { headers: { Accept: 'text/html' } });
        const fresh = new DOMParser().parseFromString(data, 'text/html').querySelector('[data-chat-thread]');
        if (!fresh) {
            window.location.reload();
            return;
        }
        thread.replaceChildren(...fresh.childNodes);
        lastId = Number(fresh.dataset.lastId || 0);
        offerState = fresh.dataset.offerState || '';
        scrollToBottom();
    };

    // Cek pesan baru tiap 3 detik, lalu makin jarang sampai 15 detik selama percakapan sepi.
    const minDelay = 3000;
    const maxDelay = 15000;
    let delay = minDelay;
    let timer = null;

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(poll, delay);
    };

    const poll = async () => {
        if (polling) return;
        // Tab yang tidak terlihat berhenti mengecek; dilanjutkan oleh visibilitychange.
        if (document.hidden) return;
        polling = true;
        try {
            const { data } = await window.axios.get(messagesUrl, { params: { after: lastId } });
            if (data.latest_offer_state !== offerState) {
                // Chat wishlist juga punya formulir dan kartu di luar daftar pesan yang ikut berubah.
                if (isWishlist) {
                    window.location.reload();
                    return;
                }
                await refreshThread();
                delay = minDelay;
            } else if (data.messages.length) {
                data.messages.forEach(appendMessage);
                scrollToBottom();
                delay = minDelay;
            } else {
                delay = Math.min(maxDelay, delay * 1.3);
            }
        } catch (error) {
            // abaikan, akan dicoba lagi pada siklus berikutnya
        } finally {
            polling = false;
            schedule();
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const text = input.value.trim();
        if (!text) return;

        button.disabled = true;
        try {
            const { data } = await window.axios.post(form.action, { message_text: text });
            appendMessage(data.message);
            input.value = '';
            scrollToBottom();
            delay = minDelay;
            schedule();
        } catch (error) {
            input.setCustomValidity(error.response?.data?.errors?.message_text?.[0] ?? error.response?.data?.message ?? 'Pesan gagal dikirim.');
            input.reportValidity();
            input.setCustomValidity('');
        } finally {
            button.disabled = false;
            input.focus();
        }
    });

    // Menekan "Kirim penawaran" juga mengirim pesan yang sudah diketik, supaya tidak hilang.
    const offerForm = document.querySelector('[data-wishlist-offer-form]');
    offerForm?.addEventListener('submit', () => {
        offerForm.elements.message_text.value = input.value.trim();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) return;
        delay = minDelay;
        poll();
    });
    schedule();

    // Setelah "Muat pesan sebelumnya", tetap di pesan yang tadi paling atas.
    const anchor = window.location.hash.startsWith('#pesan-') ? document.getElementById(window.location.hash.slice(1)) : null;
    if (anchor) {
        anchor.scrollIntoView({ block: 'start' });
    } else {
        scrollToBottom();
    }
}