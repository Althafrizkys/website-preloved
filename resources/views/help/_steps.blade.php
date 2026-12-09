{{-- Daftar langkah bernomor. $steps = [[judul, keterangan], ...] --}}
<ol class="mt-3">
    @foreach ($steps as $i => [$stepTitle, $stepText])
        <li class="flex gap-3.5 border-t border-[#e1ece6] py-3.5">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#dcefe6] text-[14px] font-extrabold text-[#00523f]">{{ $i + 1 }}</span>
            <div>
                <p class="text-[15px] font-bold text-[#1f2933]">{{ $stepTitle }}</p>
                <p class="mt-0.5 text-[14px] leading-relaxed text-[#3f5249]">{!! $stepText !!}</p>
            </div>
        </li>
    @endforeach
</ol>
