@php
    $wait = max(0, (int) ($wait ?? 0));
@endphp

<x-layouts.auth title="Verifikasi OTP" badge="mail-check" :chips="false">
    <h1 class="text-center text-[22px] font-bold text-[#00382a]">Verifikasi OTP</h1>
    <p class="mt-1 text-center text-[14px] leading-relaxed text-[#5b6770]">
        Masukkan 6 digit kode yang kami kirim ke<br>
        <span class="break-all font-semibold text-[#00523f]">{{ $email }}</span>
    </p>

    {{-- Route verifikasi dan kirim ulang dikirim controller: OTP register atau OTP lupa password --}}
    <form id="otp-form" method="POST" action="{{ route($verifyRoute ?? 'otp.verify') }}" class="mt-5">
        @csrf
        <input type="hidden" name="code" id="code">

        <div class="grid grid-cols-6 gap-2 sm:gap-2.5">
            @for ($i = 1; $i <= 6; $i++)
                <input type="text" data-otp-box inputmode="numeric" maxlength="1" autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}"
                    aria-label="Digit ke-{{ $i }}"
                    class="h-14 w-full min-w-0 rounded-[14px] border-2 border-transparent bg-[#e4eee9] text-center text-[24px] font-bold text-[#00382a] caret-[#00523f] outline-none transition focus:border-[#00523f] focus:bg-[#f3f8f5]">
            @endfor
        </div>

        <div class="mt-3 min-h-[20px] text-center text-[13px]">
            @if (session('status'))
                <p class="text-[#00523f]">{{ session('status') }}</p>
            @endif
            @error('code')
                <p class="text-[#c0392b]">{{ $message }}</p>
            @enderror
        </div>

        {{-- Hitung mundur kirim ulang; batas sebenarnya tetap dicek di server --}}
        <p class="mt-1 text-center text-[14px] text-[#5b6770]">
            <span data-resend-wait @class(['hidden' => $wait === 0])>
                Kirim ulang kode dalam
                <span data-countdown="{{ $wait }}" class="font-semibold text-[#00523f]">{{ sprintf('%02d:%02d', intdiv($wait, 60), $wait % 60) }}</span>
            </span>
            <span data-resend-ready @class(['hidden' => $wait > 0])>
                Tidak menerima kode?
                <button type="submit" form="resend-form" class="cursor-pointer font-semibold text-[#00523f] hover:underline">Kirim ulang</button>
            </span>
        </p>

        <button type="submit"
            class="mt-5 h-12 w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[16px] font-semibold text-white shadow-[0_6px_16px_rgba(0,82,63,0.30)] transition hover:brightness-110 active:scale-[0.99]">
            Verifikasi
        </button>
    </form>

    {{-- Form terpisah untuk kirim ulang (dipanggil lewat atribut form pada tombol "Kirim ulang") --}}
    <form id="resend-form" method="POST" action="{{ route($resendRoute ?? 'otp.resend') }}">
        @csrf
    </form>

    <x-slot:scripts>
        <script nonce="{{ Vite::cspNonce() }}">
            (function () {
                const boxes = Array.from(document.querySelectorAll('[data-otp-box]'));
                const hidden = document.getElementById('code');
                const form = document.getElementById('otp-form');

                boxes.forEach(function (box, i) {
                    // Hanya angka; pindah ke kotak berikutnya setelah diisi.
                    box.addEventListener('input', function () {
                        box.value = box.value.replace(/\D/g, '').slice(0, 1);
                        if (box.value && boxes[i + 1]) {
                            boxes[i + 1].focus();
                        }
                    });

                    // Backspace pada kotak kosong kembali ke kotak sebelumnya.
                    box.addEventListener('keydown', function (e) {
                        if (e.key === 'Backspace' && !box.value && boxes[i - 1]) {
                            boxes[i - 1].focus();
                        }
                    });

                    // Tempel 6 digit sekaligus.
                    box.addEventListener('paste', function (e) {
                        const digits = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, boxes.length);
                        if (!digits) {
                            return;
                        }
                        e.preventDefault();
                        digits.split('').forEach(function (d, k) {
                            boxes[k].value = d;
                        });
                        boxes[Math.min(digits.length, boxes.length - 1)].focus();
                    });
                });

                // Gabungkan 6 kotak menjadi satu nilai "code" saat dikirim.
                form.addEventListener('submit', function () {
                    hidden.value = boxes.map(function (b) { return b.value; }).join('');
                });

                boxes[0].focus();

                // Hitung mundur kirim ulang.
                const counter = document.querySelector('[data-countdown]');
                const waitText = document.querySelector('[data-resend-wait]');
                const readyText = document.querySelector('[data-resend-ready]');
                let left = Number(counter.dataset.countdown || 0);

                const tick = function () {
                    if (left <= 0) {
                        waitText.classList.add('hidden');
                        readyText.classList.remove('hidden');
                        return;
                    }
                    counter.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
                    left -= 1;
                    setTimeout(tick, 1000);
                };

                tick();
            })();
        </script>
    </x-slot:scripts>
</x-layouts.auth>
