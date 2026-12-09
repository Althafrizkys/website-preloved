<x-layouts.app title="Pusat bantuan">
    <div class="mx-auto max-w-[1184px]">
        <h1 class="text-[28px] font-extrabold text-[#00382a] sm:text-[32px]">Pusat bantuan</h1>
        <p class="mt-1.5 text-[15px] text-[#5b6770]">Panduan memakai Seklov dan aturan yang berlaku.</p>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($topics as $slug => [$title, $summary, $tone])
                <a href="{{ route('help.show', $slug) }}" class="group rounded-[22px] border border-[#e1ece6] bg-white p-4 transition hover:-translate-y-0.5 hover:border-[#00523f]/40 sm:p-5">
                    <span class="flex size-10 items-center justify-center rounded-[12px] {{ $tone }}">@include('help._icon', ['slug' => $slug])</span>
                    <h2 class="mt-3 text-[16px] font-extrabold text-[#1f2933] group-hover:text-[#00523f]">{{ $title }}</h2>
                    <p class="mt-1 text-[13px] leading-snug text-[#5b6770]">{{ $summary }}</p>
                </a>
            @endforeach
        </div>

        <section class="mt-6 flex flex-col gap-3 rounded-[24px] bg-[#dcefe6] p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h2 class="text-[17px] font-extrabold text-[#00382a]">Belum ketemu jawabannya?</h2>
                <p class="mt-1 text-[14px] text-[#3f5249]">Kirim pertanyaanmu ke tim Seklov, kami balas lewat email.</p>
            </div>
            <a href="mailto:seklov.app@gmail.com" class="inline-flex h-11 shrink-0 items-center justify-center rounded-full bg-[#00523f] px-5 text-[14px] font-bold text-white transition hover:bg-[#006c52]">Email seklov.app@gmail.com</a>
        </section>
    </div>
</x-layouts.app>
