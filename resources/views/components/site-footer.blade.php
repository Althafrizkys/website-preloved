{{-- Footer situs (dipakai layout utama dan halaman yang punya layout sendiri). --}}
@php
    $link = 'text-[14px] text-white/78 transition hover:text-white';
    $heading = 'mb-3 text-[15px] font-extrabold';
    $explore = [
        ['Beranda', route('home')],
        ['Permintaan barang', route('wishlist.index')],
        ['Tentang kami', route('about')],
        ['FAQ', route('faq')],
    ];
    $help = collect(\App\Http\Controllers\HelpController::TOPICS)->map(fn ($topic, $slug) => [$topic[0], route('help.show', $slug)]);
@endphp
<footer class="bg-[#002f23] px-5 pt-10 pb-6 text-white sm:px-8">
    <div class="mx-auto grid max-w-[1272px] gap-8 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                <img src="{{ asset('images/logo-seklov.png') }}" alt="" class="size-9 rounded-[11px]">
                <span class="text-[20px] font-extrabold">Seklov</span>
            </a>
            <p class="mt-3 max-w-[280px] text-[14px] leading-relaxed text-white/78">Marketplace preloved terpercaya mahasiswa Karawang.</p>
            <span class="mt-3.5 inline-flex rounded-full bg-white/10 px-3 py-1.5 text-[12px] font-bold">Khusus mahasiswa UNSIKA &amp; UBP</span>
        </div>

        <nav aria-label="Jelajah">
            <p class="{{ $heading }}">Jelajah</p>
            <ul class="space-y-2.5">
                @foreach ($explore as [$label, $url])
                    <li><a href="{{ $url }}" class="{{ $link }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div>
            <a href="{{ route('help.index') }}" class="{{ $heading }} block hover:underline">Pusat bantuan</a>
            <ul class="space-y-2.5">
                @foreach ($help as [$label, $url])
                    <li><a href="{{ $url }}" class="{{ $link }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>

        <div>
            <p class="{{ $heading }}">Hubungi kami</p>
            <a href="mailto:seklov.app@gmail.com" class="{{ $link }} inline-flex items-center gap-2">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                seklov.app@gmail.com
            </a>
        </div>
    </div>

    <div class="mx-auto mt-8 flex max-w-[1272px] flex-col gap-1 border-t border-white/12 pt-4 text-[12px] text-white/60 sm:flex-row sm:justify-between">
        <p>© {{ date('Y') }} Seklov. Dibuat oleh mahasiswa Informatika UNSIKA.</p>
        <p class="flex gap-4">
            <a href="{{ route('help.show', 'syarat-ketentuan') }}" class="hover:text-white">Syarat</a>
            <a href="{{ route('help.show', 'kebijakan-privasi') }}" class="hover:text-white">Privasi</a>
        </p>
    </div>
</footer>
