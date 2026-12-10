const thread = document.querySelector('[data-chat-thread]');
const form = document.querySelector('[data-chat-form]');

if (thread && form) {
    const messagesUrl = thread.dataset.messagesUrl;
    const myId = Number(thread.dataset.me);
    let lastId = Number(thread.dataset.lastId || 0);
    let offerState = thread.dataset.offerState || '';
    const watchOffers = thread.dataset.watchOffers === 'true';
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

    const poll = async () => {
        if (polling || document.hidden) return;
        polling = true;
        try {
            const { data } = await window.axios.get(messagesUrl, { params: { after: lastId } });
            if (watchOffers && data.latest_offer_state !== offerState) {
                window.location.reload();
                return;
            }
            if (data.messages.length) {
                data.messages.forEach(appendMessage);
                scrollToBottom();
            }
        } catch (error) {
            // abaikan, akan dicoba lagi pada siklus berikutnya
        } finally {
            polling = false;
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
        } catch (error) {
            input.setCustomValidity(error.response?.data?.errors?.message_text?.[0] ?? error.response?.data?.message ?? 'Pesan gagal dikirim.');
            input.reportValidity();
            input.setCustomValidity('');
        } finally {
            button.disabled = false;
            input.focus();
        }
    });

    setInterval(poll, 3000);
    document.addEventListener('visibilitychange', poll);
    scrollToBottom();
}