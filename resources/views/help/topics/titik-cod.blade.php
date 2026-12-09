<p>Lokasi pertemuan resmi yang bisa dipilih saat checkout. Daftar ini dikelola admin Seklov.</p>

@forelse ($meetingPoints as $campus => $points)
    <h2 class="mt-6 flex items-center gap-2 text-[18px] font-extrabold text-[#00382a]">
        {{ $campus }}
        <span class="rounded-full bg-[#dcefe6] px-2.5 py-0.5 text-[12px] font-bold text-[#00523f]">{{ $points->count() }} titik</span>
    </h2>
    <ul class="mt-3 grid gap-2.5 sm:grid-cols-2">
        @foreach ($points as $point)
            <li class="flex gap-3 rounded-[18px] bg-[#f3f8f5] p-3.5">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-[#00523f]" aria-hidden="true">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                </span>
                <div>
                    <p class="text-[15px] font-bold text-[#1f2933]">{{ $point->point_name }}</p>
                    <p class="text-[13px] leading-snug text-[#5b6770]">{{ $point->address_description }}</p>
                </div>
            </li>
        @endforeach
    </ul>
@empty
    <p class="mt-5 rounded-[18px] bg-[#f3f8f5] px-4 py-6 text-center text-[14px]">Belum ada titik COD aktif.</p>
@endforelse
