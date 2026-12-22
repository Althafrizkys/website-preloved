<x-layouts.app title="Poin Reward">
    <nav aria-label="Breadcrumb" class="mb-5 flex items-center gap-2 text-[14px] text-[#5b6770]">
        <a href="{{ route('profile.me') }}" class="font-medium text-[#00523f] hover:underline">Profil Saya</a>
        <span aria-hidden="true">/</span>
        <span>Poin Reward</span>
    </nav>

    <section class="flex flex-col gap-5 rounded-[26px] bg-[#dcefe6] px-6 py-7 sm:flex-row sm:items-center sm:justify-between sm:rounded-[32px] sm:px-8">
        <div class="max-w-[600px]">
            <h1 class="text-[26px] leading-tight font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[30px]">Poin Reward</h1>
            <p class="mt-2 text-[14px] leading-relaxed text-[#3f5249] sm:text-[15px]">Setiap rating setelah COD selesai memberi +{{ \App\Models\RewardRecord::RATING_POINTS }} poin untuk pemberi dan penerima rating. Untuk saat ini poin belum bisa ditukar.</p>
        </div>
        <div class="shrink-0 rounded-[20px] border border-[#e1ece6] bg-white px-4 py-3 text-center">
            <p class="text-[26px] font-extrabold text-[#00523f] sm:text-[28px]">{{ number_format($totalPoints, 0, ',', '.') }}</p>
            <p class="text-[12px] text-[#5b6770]">total poin kamu</p>
        </div>
    </section>

    <h2 class="mt-7 mb-4 text-[21px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[24px]">Riwayat poin</h2>

    @if ($rewards->isNotEmpty())
        <ul class="flex flex-col gap-2.5">
            @foreach ($rewards as $reward)
                <li class="flex items-center justify-between gap-3 rounded-[20px] border border-[#e1ece6] bg-white px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-[15px] font-bold text-[#1f2933]">{{ $reward->description }}</p>
                        <p class="mt-1 text-[12px] text-[#5b6770]">{{ $reward->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                    </div>
                    <span class="shrink-0 text-[16px] font-extrabold text-[#00523f]">{{ $reward->points > 0 ? '+' : '' }}{{ number_format($reward->points, 0, ',', '.') }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $rewards->links() }}</div>
    @else
        <div class="rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white px-5 py-12 text-center">
            <h3 class="text-[18px] font-extrabold text-[#00382a]">Belum ada poin</h3>
            <p class="mt-2 text-[14px] text-[#5b6770]">Selesaikan COD, lalu beri rating dari halaman transaksi.</p>
            <a href="{{ route('transactions.index') }}" class="mt-5 inline-flex h-12 items-center justify-center rounded-full bg-[#00523f] px-6 text-[14px] font-bold text-white transition hover:bg-[#006c52]">Lihat transaksi</a>
        </div>
    @endif
</x-layouts.app>
