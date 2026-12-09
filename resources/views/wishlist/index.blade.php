@php
    $me = (int) (auth()->user()?->user_id ?? 0);
    $field = 'h-12 cursor-pointer appearance-none rounded-full border-2 border-transparent bg-white pr-10 pl-5 text-[14px] font-semibold text-[#1f2933] shadow-[0_0_0_1px_#e1ece6] outline-none transition focus:border-[#00523f]';
    $hasFilter = $search !== '' || $selectedCategory !== '' || $selectedCondition !== '';
@endphp

<x-layouts.app title="Permintaan Barang">
    @if (session('success'))
        <p role="status" class="mb-4 rounded-[18px] bg-[#dcefe6] px-4 py-3 text-[14px] font-medium text-[#00523f]">{{ session('success') }}</p>
    @endif

    <section class="flex flex-col gap-5 rounded-[26px] bg-[#dcefe6] px-6 py-7 sm:flex-row sm:items-center sm:justify-between sm:rounded-[32px] sm:px-8">
        <div class="max-w-[600px]">
            <h1 class="text-[26px] leading-tight font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[30px]">Permintaan Barang</h1>
            <p class="mt-2 text-[14px] leading-relaxed text-[#3f5249] sm:text-[15px]">Barang yang sedang dicari mahasiswa. Punya barangnya? Mulai chat dari kartu wishlist untuk menawarkan barangmu.</p>
        </div>
        <a href="{{ auth()->check() ? route('wishlist.create') : route('login') }}" class="inline-flex h-12 shrink-0 items-center justify-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-7 text-[15px] font-bold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110 sm:h-[52px]">+ Minta Barang</a>
    </section>

    <form method="GET" action="{{ route('wishlist.index') }}" role="search" class="mt-5 flex flex-wrap items-center gap-2.5">
        <label class="flex h-12 min-w-0 flex-[1_1_260px] items-center gap-2 rounded-full border-2 border-transparent bg-white px-5 shadow-[0_0_0_1px_#e1ece6] transition focus-within:border-[#00523f]">
            <svg class="size-[18px] shrink-0 text-[#00523f]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m16.5 16.5 4 4" stroke="currentColor" stroke-linecap="round" stroke-width="2"/></svg>
            <span class="sr-only">Cari nama barang</span>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama barang..." class="min-w-0 flex-1 border-0 bg-transparent text-[15px] outline-none placeholder:text-[#6b7a82] focus:ring-0">
        </label>

        <div class="relative">
            <select name="kategori" onchange="this.form.submit()" class="{{ $field }}" aria-label="Kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->category_id }}" @selected($selectedCategory === (string) $category->category_id)>{{ $category->category_name }}</option>
                @endforeach
            </select>
            <svg class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-[#00523f]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"/></svg>
        </div>

        <div class="relative">
            <select name="kondisi" onchange="this.form.submit()" class="{{ $field }}" aria-label="Kondisi">
                <option value="">Semua kondisi</option>
                @foreach ($conditions as $condition)
                    <option value="{{ $condition }}" @selected($selectedCondition === $condition)>{{ $condition }}</option>
                @endforeach
            </select>
            <svg class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-[#00523f]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"/></svg>
        </div>

        <button type="submit" class="h-12 cursor-pointer rounded-full bg-[#00523f] px-6 text-[14px] font-bold text-white transition hover:bg-[#006c52]">Cari</button>

        @if ($hasFilter)
            <a href="{{ route('wishlist.index') }}" class="inline-flex h-12 items-center px-2 text-[14px] font-semibold text-[#00523f] hover:underline">Reset filter</a>
        @endif
    </form>

    <div class="mt-7 mb-4 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-[21px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[24px]">Sedang dicari</h2>
        <p class="text-[14px] text-[#5b6770]">{{ $wishlists->total() }} barang</p>
    </div>

    @if ($wishlists->isNotEmpty())
        <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($wishlists as $wishlist)
                <x-wishlist-card :wishlist="$wishlist" :is-owner="$me === (int) $wishlist->user_id" :show-user="true" />
            @endforeach
        </div>
        <div class="mt-8">{{ $wishlists->links() }}</div>
    @else
        <div class="rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white px-5 py-12 text-center">
            <h3 class="text-[18px] font-extrabold text-[#00382a]">Belum ada permintaan barang yang cocok</h3>
            <p class="mt-2 text-[14px] text-[#5b6770]">Coba ubah kata pencarian atau filter.</p>
        </div>
    @endif
</x-layouts.app>
