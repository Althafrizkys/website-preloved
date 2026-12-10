@php
    $story = [
        'Pernah bingung cari barang kuliah bekas yang terjangkau, seperti buku, elektronik, perlengkapan kos, sampai outfit? Atau punya barang layak pakai di kos, tapi cuma bisa dipromosikan lewat Story WhatsApp yang cepat tenggelam?',
        'Selama ini jual-beli preloved antar mahasiswa masih berantakan, jangkauannya terbatas, dan sering tidak sesuai saat COD.',
        'Dari situ lahir Seklov (Student Exclusive Karawang Preloved): marketplace khusus mahasiswa UNSIKA dan UBP untuk jual-beli barang bekas maupun baru secara aman, praktis, dan terpercaya.',
    ];
    $reasons = [
        ['cap', 'Khusus mahasiswa', 'Daftar pakai email kampus. Kamu bertransaksi dengan sesama mahasiswa UNSIKA dan UBP.'],
        ['pin', 'COD di titik resmi', 'Ketemu di titik COD kampus yang dipilih admin: ramai, mudah dicari, dan aman.'],
        ['chat', 'Nego & chat langsung', 'Tawar harga dan atur jadwal COD lewat chat tanpa pindah ke WhatsApp.'],
        ['cam', 'Foto asli barang', 'Setiap barang wajib punya foto, ditambah info kondisi, lama pemakaian, dan kekurangannya.'],
    ];
    $icons = [
        'cap' => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
        'chat' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'cam' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
    ];
    $team = ['Rey' => 'tim-rey.jpg', 'Akmal' => 'tim-akmal.jpg', 'Althaf' => 'tim-althaf.jpg'];
@endphp

<x-layouts.app title="Tentang kami" description="Seklov dibuat oleh mahasiswa Informatika UNSIKA: marketplace preloved khusus mahasiswa UNSIKA &amp; UBP dengan COD di titik resmi kampus.">
    {{-- Hero --}}
    <section class="grid overflow-hidden rounded-[28px] bg-linear-to-br from-[#002f23] via-[#00523f] to-[#0b6b51] text-white sm:rounded-[32px] md:grid-cols-[1.3fr_1fr]">
        <div class="px-6 py-10 sm:px-12 sm:py-14">
            <span class="inline-flex rounded-full bg-[#b7f0dc] px-3 py-1.5 text-[13px] font-bold text-[#00382a]">Tentang Seklov</span>
            <h1 class="mt-4 text-[36px] leading-[1.05] font-extrabold tracking-[-0.02em] sm:text-[50px]">Dari mahasiswa, untuk mahasiswa.</h1>
            <p class="mt-4 max-w-[460px] text-[16px] leading-relaxed text-white/85 sm:text-[17px]">Tempat jual-beli barang preloved khusus mahasiswa UNSIKA dan UBP.</p>
        </div>
        <img src="{{ asset('images/about/hero.jpg') }}" alt="Barang-barang preloved mahasiswa: buku, lampu meja, tas, dan sepatu" class="hidden h-full w-full object-cover md:block">
    </section>

    {{-- Cerita --}}
    <section class="mx-auto mt-12 grid max-w-[1184px] gap-6 md:mt-14 md:grid-cols-[1fr_1.3fr] md:gap-10" aria-labelledby="story-title">
        <h2 id="story-title" class="text-[28px] leading-tight font-extrabold text-[#00382a] sm:text-[34px]">Berawal dari masalah kita di kampus</h2>
        <div class="space-y-4 text-[16px] leading-[1.75] text-[#3f5249]">
            @foreach ($story as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </div>
    </section>

    {{-- Alasan --}}
    <section class="mx-auto mt-12 max-w-[1184px] md:mt-14" aria-labelledby="why-title">
        <h2 id="why-title" class="text-[26px] font-extrabold text-[#00382a] sm:text-[30px]">Kenapa Seklov?</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($reasons as [$icon, $title, $text])
                <article class="rounded-[24px] border border-[#e1ece6] bg-white p-5 sm:rounded-[28px] sm:p-6">
                    <span class="flex size-12 items-center justify-center rounded-full bg-[#fff3d6] text-[#8a6500]">
                        <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>
                    </span>
                    <h3 class="mt-4 text-[17px] font-extrabold text-[#00382a]">{{ $title }}</h3>
                    <p class="mt-1.5 text-[14px] leading-relaxed text-[#3f5249]">{{ $text }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Tim --}}
    <section class="mx-auto mt-12 grid max-w-[1184px] items-center gap-7 md:mt-14 lg:grid-cols-[1fr_1.4fr]" aria-labelledby="team-title">
        <div>
            <h2 id="team-title" class="text-[26px] font-extrabold text-[#00382a] sm:text-[30px]">Di balik Seklov</h2>
            <p class="mt-3 text-[16px] leading-[1.75] text-[#3f5249]">Kami tiga mahasiswa Informatika UNSIKA, teman sekelas di semester 5. Berawal dari keresahan melihat barang mahasiswa berserakan di Story WA dan grup kelas, kami menggabungkan ilmu kuliah untuk membangun Seklov: marketplace yang aman, praktis, dan terpercaya untuk ekosistem kampus kita.</p>
        </div>
        <ul class="grid grid-cols-3 gap-3 sm:gap-4">
            @foreach ($team as $name => $photo)
                <li class="rounded-[22px] border border-[#e1ece6] bg-white p-2 text-center sm:rounded-[26px] sm:p-2.5">
                    <img src="{{ asset('images/about/'.$photo) }}" alt="Ilustrasi {{ $name }}" loading="lazy" class="aspect-[335/363] w-full rounded-[16px] bg-[#1f7a5c] object-cover sm:rounded-[20px]">
                    <p class="mt-2.5 text-[15px] font-extrabold sm:text-[17px]">{{ $name }}</p>
                    <p class="mb-1.5 text-[12px] text-[#5b6770] sm:text-[13px]">Informatika UNSIKA</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Ajakan --}}
    <section class="mx-auto mt-12 flex max-w-[1184px] flex-col gap-5 rounded-[28px] bg-linear-to-br from-[#002f23] via-[#00523f] to-[#0b8f6c] px-6 py-7 text-white sm:rounded-[32px] sm:px-8 md:mt-14 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="text-[22px] leading-tight font-extrabold sm:text-[26px]">Barang lama jadi cuan, butuh barang jadi hemat.</p>
            <p class="mt-1.5 text-[15px] text-white/80">Mulai dari barang yang sudah tidak kamu pakai.</p>
        </div>
        <div class="flex shrink-0 gap-2.5">
            <a href="{{ route('home') }}" class="inline-flex h-12 items-center rounded-full bg-white/14 px-5 text-[15px] font-bold transition hover:bg-white/20">Lihat barang</a>
            <a href="{{ route('products.create') }}" class="inline-flex h-12 items-center rounded-full bg-white px-6 text-[15px] font-bold text-[#00382a] transition hover:bg-[#e4eee9]">Mulai jual</a>
        </div>
    </section>
</x-layouts.app>
