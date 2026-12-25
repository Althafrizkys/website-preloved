<x-layouts.app title="Barang sudah tidak dijual" description="Barang ini sudah tidak dijual di Seklov." :noindex="true">
    <section class="grid items-center gap-6 rounded-[28px] border border-[#e1ece6] bg-white p-6 sm:p-10 md:grid-cols-[1.2fr_1fr]">
        <div>
            <h1 class="text-[26px] leading-tight font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[32px]">Barang ini sudah tidak dijual</h1>
            <p class="mt-3 text-[16px] leading-relaxed text-[#3f5249]">
                Postingannya sudah tidak aktif, jadi barangnya tidak bisa dilihat atau dibeli lagi.
                {{ $otherProducts->isNotEmpty() ? 'Coba lihat barang lain yang masih tersedia di bawah.' : 'Coba cari barang lain di Beranda.' }}
            </p>
            <a href="{{ route('home') }}" class="mt-6 inline-flex h-12 items-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-6 text-[15px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.25)] transition hover:brightness-110">Ke Beranda</a>
        </div>
        <div class="hidden justify-center rounded-[26px] bg-[#dcefe6] px-4 pt-6 md:flex">
            <img src="{{ asset('images/karakter-mahasiswa.png') }}" alt="" class="w-full max-w-[300px]">
        </div>
    </section>

    @if ($otherProducts->isNotEmpty())
        <section class="mt-9" aria-labelledby="other-products-title">
            <h2 id="other-products-title" class="mb-4 text-[20px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[22px]">Barang lain yang masih tersedia</h2>
            <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($otherProducts as $otherProduct)
                    <x-product-card :product="$otherProduct" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
