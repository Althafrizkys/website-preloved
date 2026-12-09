<section class="mt-5 rounded-[24px] border border-[#e1ece6] bg-white p-5 sm:mt-7 sm:rounded-[28px] sm:p-6" aria-labelledby="incoming-offers-title">
    <h2 id="incoming-offers-title" class="text-[20px] font-extrabold text-[#00382a]">Tawaran masuk</h2>
    <p class="mt-1 text-[13px] leading-5 text-[#5b6770]">Tinjau riwayat tawaran. Kamu hanya bisa menerima atau menolak tawaran yang masih menunggu.</p>

    @if ($conversations->isEmpty())
        <p class="mt-4 rounded-[18px] bg-[#f3f8f5] px-4 py-3.5 text-[14px] text-[#5b6770]">Belum ada tawaran untuk barang ini.</p>
    @else
        <div class="mt-5 space-y-5">
            @foreach ($conversations as $conversation)
                <article class="rounded-[20px] bg-[#f3f8f5] p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[15px] font-bold text-[#1f2933]">
    <x-profile-link :user="$conversation->buyer">{{ $conversation->buyer?->name ?? 'Pembeli' }}</x-profile-link>
</h3>
                            @if ($conversation->buyer?->campus)
                                <p class="mt-0.5 text-[12px] text-[#5b6770]">{{ $conversation->buyer->campus }}</p>
                            @endif
                        </div>
                        <span class="text-[11px] text-[#5b6770]">Percakapan #{{ $conversation->conversation_id }}</span>
                    </div>

                    @include('negotiations._timeline', [
                        'conversation' => $conversation,
                        'negotiations' => $conversation->negotiations,
                        'product' => $product,
                        'canRespond' => true,
                    ])
                </article>
            @endforeach
        </div>
    @endif
</section>
