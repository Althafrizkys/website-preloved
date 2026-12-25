<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <h2 class="text-[20px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[22px]">Ulasan</h2>
    <p class="text-[13px] text-[#5b6770]">{{ $items->count() }} ulasan</p>
</div>

<div class="space-y-3">
    @forelse ($items as $rating)
        @php $reviewer = $reviewers[$rating->reviewer_id] ?? null; @endphp
        <article class="kartu-muncul flex gap-4 rounded-[24px] border border-[#e1ece6] bg-white p-4 sm:p-5">
            @if ($reviewer)
                <x-avatar :user="$reviewer" size="size-11" text="text-base" />
            @endif
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[14px] font-semibold text-[#1f2933]">
                        @if ($reviewer)
                            <a href="{{ route('store.show', $reviewer) }}" class="hover:underline">{{ $reviewer->name }}</a>
                        @else
                            Pengguna
                        @endif
                    </p>
                    <span class="text-[12px] text-[#5b6770]">{{ \Illuminate\Support\Carbon::parse($rating->created_at)->format('d/m/Y') }}</span>
                </div>
                <div class="mt-1">
                    <x-star-rating :rating="$rating->stars" size="size-4" />
                </div>
                @if ($rating->review)
                    <p class="mt-2 break-words text-[14px] leading-6 text-[#3f5249]">{{ $rating->review }}</p>
                @endif
                @foreach ($rating->transaction?->items ?? [] as $item)
                    <x-reviewed-item :item="$item" />
                @endforeach
            </div>
        </article>
    @empty
        <div class="rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white px-5 py-12 text-center">
            <h3 class="text-[18px] font-extrabold text-[#00382a]">Belum ada ulasan</h3>
            <p class="mt-2 text-[14px] text-[#5b6770]">Ulasan muncul setelah transaksi selesai dan diberi rating.</p>
        </div>
    @endforelse
</div>