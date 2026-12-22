<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Detail Transaksi #{{ $transaction->transaction_id }} — Seklov</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-6">
            <x-navbar detail />
        </header>

        @php
            $mp = $transaction->meetingPoint;
            $party = fn ($user) => trim(($user?->campus ?? '').' · Angkatan '.($user?->cohort ?? '-'), ' ·');
        @endphp

        <main class="mx-auto max-w-[760px] px-4 pt-6 pb-16 sm:px-6">
            <nav class="flex flex-wrap items-center gap-2 text-[13px] text-[#5b6770] sm:text-[14px]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="font-medium text-[#00523f] hover:underline">Beranda</a>
                <span aria-hidden="true">›</span>
                <a href="{{ route('transactions.index') }}" class="font-medium text-[#00523f] hover:underline">Daftar Transaksi</a>
                <span aria-hidden="true">›</span>
                <span class="font-semibold text-[#1f2933]">Pesanan #{{ $transaction->transaction_id }}</span>
            </nav>

            @if (session('success'))
                <p class="mt-4 rounded-[18px] bg-[#dcefe6] px-4 py-3 text-[14px] font-medium text-[#00523f]" role="status">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="mt-4 rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]" role="alert">{{ session('error') }}</p>
            @endif
            @error('transaction')
                <p class="mt-4 rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]" role="alert">{{ $message }}</p>
            @enderror

            {{-- Tiket COD --}}
            <article class="mt-4 overflow-hidden rounded-[28px] bg-white shadow-[0_16px_40px_rgba(0,47,35,0.10)] sm:rounded-[32px]" aria-labelledby="ticket-title">
                <header class="relative px-5 py-6 text-white sm:px-7 sm:py-7"
                    style="background: radial-gradient(circle at 90% 10%, rgba(159, 225, 203, 0.30), transparent 45%), linear-gradient(135deg, #002f23 0%, #00523f 55%, #0b8f6c 100%);">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[13px] font-bold text-[#b7f0dc]">Tiket COD · Pesanan #{{ $transaction->transaction_id }}</p>
                        <span class="rounded-full px-3 py-1 text-[12px] font-extrabold {{ $transaction->status_badge_class }}">{{ $transaction->status_label }}</span>
                    </div>
                    <h1 id="ticket-title" class="sr-only">Detail Pesanan COD</h1>
                    <p class="mt-4 text-[14px] text-white/80">Ketemuan di</p>
                    <p class="mt-0.5 text-[24px] leading-tight font-extrabold sm:text-[28px]">{{ $mp?->campus }}, {{ $mp?->point_name }}</p>
                    @if ($mp?->address_description)
                        <p class="mt-1.5 text-[14px] text-white/85">{{ $mp->address_description }}</p>
                    @endif
                    @if ($transaction->transaction_status === 'dijadwalkan' && $transaction->schedule_label)
                        <p class="mt-3 text-[15px] font-bold text-[#b7f0dc]">{{ $transaction->schedule_label }}</p>
                    @endif
                    <p class="mt-3 text-[12px] text-white/70">Dibuat pada {{ $transaction->created_at?->format('d M Y, H:i') }} WIB</p>
                </header>

                <div class="mx-5 border-t-2 border-dashed border-[#cfe0d7] sm:mx-6" aria-hidden="true"></div>

                <div class="px-5 py-5 sm:px-7 sm:py-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="min-w-0">
                            <p class="text-[12px] font-bold text-[#5b6770]">Pembeli</p>
                            <p class="mt-0.5 truncate text-[15px] font-extrabold">
                                <x-profile-link :user="$transaction->buyer" class="text-[#1f2933]">{{ $transaction->buyer?->name }}</x-profile-link>
                            </p>
                            <p class="text-[12px] text-[#5b6770]">{{ $party($transaction->buyer) }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[12px] font-bold text-[#5b6770]">Penjual</p>
                            <p class="mt-0.5 truncate text-[15px] font-extrabold">
                                <x-profile-link :user="$transaction->seller" class="text-[#1f2933]">{{ $transaction->seller?->name }}</x-profile-link>
                            </p>
                            <p class="text-[12px] text-[#5b6770]">{{ $party($transaction->seller) }}</p>
                        </div>
                    </div>

                    @if ($transaction->buyer_notes)
                        <p class="mt-4 rounded-[16px] bg-[#f3f8f5] px-4 py-3 text-[14px] text-[#3f5249]">
                            <span class="font-bold text-[#1f2933]">Catatan untuk Penjual:</span> "{{ $transaction->buyer_notes }}"
                        </p>
                    @endif

                    <h2 class="mt-5 text-[15px] font-extrabold text-[#00382a]">Produk Dipesan</h2>
                    <div class="mt-1">
                        @foreach ($transaction->items as $item)
                            @php($cover = $item->product?->media->firstWhere('media_type', 'foto'))
                            <div class="flex items-center gap-3.5 border-b border-[#eef4f1] py-3 last:border-b-0">
                                <div class="size-14 shrink-0 overflow-hidden rounded-[16px] bg-[#e4eee9]">
                                    @if ($cover)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($cover->media_url) }}" alt="" class="size-full object-cover">
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-[15px] font-bold break-words">{{ $item->item_name_snapshot ?? $item->product?->product_name ?? 'Produk' }}</h3>
                                    <p class="text-[13px] text-[#5b6770]">Rp{{ number_format((float) $item->agreed_price, 0, ',', '.') }} × {{ $item->quantity }}</p>
                                </div>
                                <span class="shrink-0 text-[15px] font-extrabold text-[#00523f]">Rp{{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-2 border-t-2 border-dashed border-[#cfe0d7] pt-4">
                        <p class="flex justify-between text-[14px] text-[#5b6770]">
                            <span>Subtotal Produk</span>
                            <span class="font-bold text-[#1f2933]">Rp{{ number_format((float) $transaction->subtotal_price, 0, ',', '.') }}</span>
                        </p>
                        <p class="mt-2 flex items-baseline justify-between gap-3">
                            <span class="text-[15px] font-bold">Total Pembayaran (COD)</span>
                            <span class="text-[26px] font-extrabold text-[#00523f] sm:text-[28px]">Rp{{ number_format((float) $transaction->total_price, 0, ',', '.') }}</span>
                        </p>
                        <p class="mt-1 text-right text-[12px] text-[#5b6770]">Bayar tunai saat ketemu di titik COD.</p>
                    </div>
                </div>
            </article>

            {{-- Form Rating (muncul setelah transaksi selesai) --}}
            @if (in_array($transaction->transaction_status, ['selesai', 'completed']))
                <section class="mt-4 rounded-[28px] bg-[#dcefe6] p-5 sm:p-6" aria-labelledby="rating-title">
                    <h2 id="rating-title" class="text-[19px] font-extrabold text-[#00382a]">
                        {{ $isSeller ? 'Beri Rating untuk Pembeli' : 'Beri Rating untuk Penjual' }}
                    </h2>
                    <p class="mt-1 text-[14px] text-[#3f5249]">
                        Bagikan pengalaman COD kamu dan dapatkan <span class="font-bold text-[#00523f]">+25 Poin Reward</span> untuk penjual &amp; pembeli!
                    </p>

                    @if ($hasRated)
                        <p class="mt-4 rounded-[18px] bg-white px-4 py-3 text-[14px] font-semibold text-[#00523f]">
                            ✓ Terima kasih! Kamu sudah memberikan rating dan mengklaim poin reward untuk transaksi ini.
                        </p>
                    @else
                        <form action="{{ route('transactions.rating', $transaction->transaction_id) }}" method="POST" class="mt-4">
                            @csrf
                            <input type="hidden" name="rating" id="ratingInput" value="5" required>

                            <p class="text-[13px] font-bold">Penilaian Bintang</p>
                            <div class="mt-1 flex flex-wrap items-center gap-1" id="starContainer">
                                @for ($i = 1; $i <= 5; $i++)
                                    <button type="button" data-star="{{ $i }}" aria-label="Beri {{ $i }} bintang"
                                        class="star-btn flex size-11 cursor-pointer items-center justify-center text-[#fbbf24] transition-transform duration-150 hover:scale-110 focus-visible:outline-2 focus-visible:outline-[#00523f]">
                                        <svg class="size-9 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                        </svg>
                                    </button>
                                @endfor
                                <span id="ratingLabel" class="ml-2 text-[14px] font-bold text-[#00523f]">Sangat Baik & Ramah</span>
                            </div>

                            <label for="review" class="mt-3 block text-[13px] font-bold">Ulasan Singkat (Opsional)</label>
                            <textarea id="review" name="review" rows="2" placeholder="Contoh: Barang sesuai deskripsi, COD tepat waktu di kampus!"
                                class="mt-1.5 w-full rounded-[20px] border-2 border-transparent bg-white px-4 py-3 text-[14px] outline-none focus:border-[#00523f]"></textarea>

                            <button type="submit" class="mt-3 h-12 w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[15px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110">
                                Kirim Rating & Klaim Poin
                            </button>
                        </form>

                            <script>
                                document.addEventListener('DOMContentLoaded', function () {
                                    const stars = document.querySelectorAll('.star-btn');
                                    const ratingInput = document.getElementById('ratingInput');
                                    const ratingLabel = document.getElementById('ratingLabel');

                                    const labels = {
                                        1: 'Sangat Buruk',
                                        2: 'Kurang Memuaskan',
                                        3: 'Cukup Baik',
                                        4: 'Baik & Lancar',
                                        5: 'Sangat Baik & Ramah'
                                    };

                                    let selectedRating = 5;

                                    function updateStars(value) {
                                        stars.forEach((btn) => {
                                            const starVal = parseInt(btn.getAttribute('data-star'));
                                            if (starVal <= value) {
                                                btn.classList.remove('text-[#e2e8f0]');
                                                btn.classList.add('text-[#fbbf24]');
                                            } else {
                                                btn.classList.remove('text-[#fbbf24]');
                                                btn.classList.add('text-[#e2e8f0]');
                                            }
                                        });
                                        ratingLabel.textContent = labels[value] || '';
                                    }

                                    stars.forEach((btn) => {
                                        btn.addEventListener('mouseenter', () => {
                                            const hoverVal = parseInt(btn.getAttribute('data-star'));
                                            updateStars(hoverVal);
                                        });

                                        btn.addEventListener('click', () => {
                                            selectedRating = parseInt(btn.getAttribute('data-star'));
                                            ratingInput.value = selectedRating;
                                            updateStars(selectedRating);
                                        });
                                    });

                                    document.getElementById('starContainer').addEventListener('mouseleave', () => {
                                        updateStars(selectedRating);
                                    });

                                    updateStars(selectedRating);
                                });
                            </script>
                    @endif
                </section>
            @endif

            {{-- Tombol aksi sesuai status --}}
            <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                @if ($isSeller && $transaction->transaction_status === 'menunggu')
                    @include('transactions._schedule-form', [
                        'action' => route('transactions.confirm', $transaction),
                        'heading' => 'Kapan ketemuannya?',
                        'button' => 'Konfirmasi Jadwal COD',
                        'primary' => true,
                    ])
                @endif

                @if ($transaction->transaction_status === 'dijadwalkan')
                    <form method="POST" action="{{ route('transactions.complete', $transaction) }}" class="sm:col-span-2" onsubmit="return confirm('Apakah transaksi COD telah selesai dan barang sudah diterima/diserahkan?')">
                        @csrf
                        <button type="submit" class="h-[52px] w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[15px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110">Tandai COD Selesai</button>
                    </form>
                @endif

                @if ($isSeller && $transaction->transaction_status === 'dijadwalkan')
                    @include('transactions._schedule-form', [
                        'action' => route('transactions.reschedule', $transaction),
                        'heading' => 'Ubah jadwal',
                        'button' => 'Simpan Jadwal Baru',
                        'primary' => false,
                    ])
                @endif

                <a href="{{ route('transactions.chat', $transaction) }}" class="flex h-12 items-center justify-center rounded-full bg-[#e4eee9] text-[15px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">
                    Hubungi {{ $isSeller ? 'Pembeli' : 'Penjual' }}
                </a>
                <a href="{{ route('transactions.index') }}" class="flex h-12 items-center justify-center rounded-full border-[1.5px] border-[#cfe0d7] bg-white text-[15px] font-bold text-[#3f5249] transition hover:bg-[#f3f8f5]">
                    Kembali ke Daftar Transaksi
                </a>

                @if ($transaction->transaction_status === 'menunggu')
                    <form method="POST" action="{{ route('transactions.cancel', $transaction) }}" class="sm:col-span-2" onsubmit="return confirm('Yakin ingin membatalkan pesanan COD ini?')">
                        @csrf
                        <button type="submit" class="h-12 w-full cursor-pointer rounded-full border-[1.5px] border-[#e8c9c9] bg-white text-[15px] font-bold text-[#a12b2b] transition hover:bg-[#fdf3f3]">Batalkan Pesanan</button>
                    </form>
                @endif
            </div>
        </main>

        {{-- Pop-up poin reward --}}
        @if (session('reward_popup'))
            <div id="rewardModal" class="fixed inset-0 z-[9999] flex items-center justify-center bg-[#001e16]/55 p-4" role="dialog" aria-modal="true" aria-labelledby="reward-title">
                <div class="max-h-[calc(100vh-2rem)] w-full max-w-[420px] overflow-y-auto overscroll-contain rounded-[28px] bg-white px-6 py-7 text-center shadow-[0_20px_50px_rgba(0,30,22,0.3)]">
                    <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-[#dcefe6] text-[#00523f]">
                        <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4Z"/><path d="M17 5h2a2 2 0 0 1 0 4h-2M7 5H5a2 2 0 0 0 0 4h2"/></svg>
                    </div>
                    <h3 id="reward-title" class="mt-4 text-[19px] font-extrabold text-[#00382a]">{{ session('reward_popup.title') }}</h3>
                    <p class="mt-3 inline-block rounded-full bg-[#dcefe6] px-5 py-1.5 text-[16px] font-extrabold text-[#00523f]">+{{ session('reward_popup.points') }} Poin Reward</p>
                    <p class="mt-3 text-[14px] leading-relaxed text-[#5b6770]">{{ session('reward_popup.message') }}</p>
                    <div class="mt-6 flex gap-2.5">
                        <a href="{{ \Illuminate\Support\Facades\Route::has('profile.index') ? route('profile.index') : route('rewards.index') }}"
                            class="flex h-12 flex-1 items-center justify-center rounded-full bg-[#00523f] text-[14px] font-bold text-white transition hover:bg-[#006c52]">Lihat Poin Saya</a>
                        <button type="button" onclick="document.getElementById('rewardModal').remove()"
                            class="h-12 flex-1 cursor-pointer rounded-full bg-[#e4eee9] text-[14px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Tutup</button>
                    </div>
                </div>
            </div>
        @endif
    </body>
</html>
