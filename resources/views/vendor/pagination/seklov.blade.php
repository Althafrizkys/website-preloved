{{-- Pagination bergaya Seklov (dipakai semua ->links(), lihat AppServiceProvider). --}}
@if ($paginator->hasPages())
    @php
        $arrow = 'inline-flex h-11 shrink-0 items-center gap-1.5 rounded-full px-4 text-[14px] font-bold transition';
        $arrowOn = $arrow.' cursor-pointer bg-white text-[#00523f] shadow-[inset_0_0_0_1.5px_#cfe0d7] hover:bg-[#dcefe6] hover:shadow-[inset_0_0_0_1.5px_#00523f]';
        $arrowOff = $arrow.' cursor-not-allowed bg-white/60 text-[#9aa8a1] shadow-[inset_0_0_0_1.5px_#e1ece6]';
        $page = 'inline-flex size-11 items-center justify-center rounded-full text-[15px] font-bold transition';
    @endphp

    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
        <p class="text-[14px] text-[#5b6770]">
            Menampilkan
            <span class="font-bold text-[#1f2933]">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-bold text-[#1f2933]">{{ $paginator->total() }}</span>
        </p>

        <div class="flex items-center gap-1.5 rounded-full bg-[#e4eee9] p-1.5">
            {{-- Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <span class="{{ $arrowOff }}" aria-disabled="true">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    <span class="hidden sm:inline">Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="{{ $arrowOn }}">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    <span class="hidden sm:inline">Sebelumnya</span>
                </a>
            @endif

            {{-- Nomor halaman (HP: hanya "x / y") --}}
            <span class="px-2 text-[14px] font-bold text-[#00382a] sm:hidden">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            <div class="hidden items-center gap-1 sm:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="{{ $page }} text-[#5b6770]" aria-hidden="true">…</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $number => $url)
                            @if ($number == $paginator->currentPage())
                                <span aria-current="page" class="{{ $page }} bg-linear-to-br from-[#00523f] to-[#0b8f6c] text-white shadow-[0_6px_14px_rgba(0,82,63,0.3)]">{{ $number }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Halaman {{ $number }}" class="{{ $page }} text-[#1f2933] hover:bg-white hover:text-[#00523f]">{{ $number }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            {{-- Berikutnya --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="{{ $arrowOn }}">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @else
                <span class="{{ $arrowOff }}" aria-disabled="true">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </span>
            @endif
        </div>
    </nav>
@endif
