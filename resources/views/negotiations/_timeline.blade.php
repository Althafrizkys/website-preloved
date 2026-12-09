<section class="mt-5" aria-label="Riwayat tawaran">
    <h3 class="text-[14px] font-extrabold text-[#00382a]">Riwayat tawaran</h3>

    @if ($negotiations->isEmpty())
        <p class="mt-2 rounded-[16px] bg-white px-4 py-3 text-[13px] text-[#5b6770] shadow-[inset_0_0_0_1px_#e1ece6]">Belum ada riwayat tawaran.</p>
    @else
        <ol class="mt-2 space-y-2">
            @foreach ($negotiations as $offer)
                @php
                    $statusLabel = match ($offer->status) {
                        'menunggu' => 'Menunggu',
                        'diterima' => 'Diterima',
                        'ditolak' => 'Ditolak',
                        default => 'Tidak aktif',
                    };
                    $isBuyerOffer = $conversation && (int) $offer->sender_id === (int) $conversation->buyer_id;
                @endphp
                <li class="rounded-[16px] bg-white px-4 py-3 shadow-[inset_0_0_0_1px_#e1ece6]">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-[13px] font-bold text-[#1f2933]">
                               <x-profile-link :user="$offer->sender">{{ $offer->sender?->name ?? 'Pengguna' }}</x-profile-link>
                                <span class="font-medium text-[#5b6770]">· {{ $isBuyerOffer ? 'Pembeli' : 'Penjual' }}</span>
                            </p>
                            <p class="mt-0.5 text-[17px] font-extrabold text-[#00523f]">Rp{{ number_format((float) $offer->offered_price, 0, ',', '.') }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-[12px] font-bold {{ $offer->status === 'menunggu' ? 'bg-[#fff3d6] text-[#7a5600]' : ($offer->status === 'diterima' ? 'bg-[#dcefe6] text-[#00523f]' : ($offer->status === 'ditolak' ? 'bg-[#fdecec] text-[#9b3434]' : 'bg-[#e4eee9] text-[#3f5249]')) }}">
                            {{ $statusLabel }}
                        </span>
                    </div>
                    <p class="mt-1 text-[12px] text-[#5b6770]">{{ $offer->created_at?->format('d M Y, H:i') }}</p>

                    @if ($canRespond && $product->status === 'tersedia' && $offer->status === 'menunggu')
                        <div class="mt-3 flex flex-wrap gap-2 border-t border-dashed border-[#d5e2db] pt-3">
                            <form method="POST" action="{{ route('negotiations.accept', $offer) }}">
                                @csrf
                                <button type="submit" class="h-10 cursor-pointer rounded-full bg-[#00523f] px-5 text-[14px] font-bold text-white transition hover:bg-[#006c52]">Terima</button>
                            </form>
                            <form method="POST" action="{{ route('negotiations.reject', $offer) }}">
                                @csrf
                                <button type="submit" class="h-10 cursor-pointer rounded-full border-2 border-[#e8c9c9] bg-white px-5 text-[14px] font-bold text-[#a12b2b] transition hover:bg-[#fdecec]">Tolak</button>
                            </form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
