@php
    $userReasons = config('seklov.user_report_reasons');
    $autoOpenReport = $errors->has('reason') || $errors->has('note');
@endphp

{{-- Popup laporan pengguna dari chat (gaya sama dengan laporan barang). --}}
<dialog
    data-user-report-dialog
    data-auto-open="{{ $autoOpenReport ? 'true' : 'false' }}"
    aria-labelledby="user-report-title"
    class="m-0 mt-auto max-h-[92vh] w-full max-w-none overflow-y-auto overscroll-contain rounded-t-[28px] border-0 bg-white p-0 text-[#1f2933] backdrop:bg-[#002f23]/45 sm:m-auto sm:w-[92vw] sm:max-w-[440px] sm:rounded-[28px] sm:shadow-[0_30px_70px_rgba(0,47,35,0.35)]"
>
    <form method="POST" action="{{ route('users.report', $other) }}" class="p-5 sm:p-6">
        @csrf
        <input type="hidden" name="conversation_id" value="{{ $active->conversation_id }}">
        <div class="mx-auto mb-3 h-[5px] w-11 rounded-full bg-[#cfe0d7] sm:hidden" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3">
            <h2 id="user-report-title" class="text-[20px] font-extrabold text-[#00382a]">Laporkan pengguna</h2>
            <button type="button" data-user-report-close aria-label="Tutup" class="flex size-10 cursor-pointer items-center justify-center rounded-full bg-[#e4eee9] text-[#00523f] transition hover:bg-[#d6e6de]">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="mt-3 flex items-center gap-3 rounded-[18px] bg-[#f3f8f5] p-2.5">
            @include('chat._avatar', ['user' => $other, 'size' => 'size-11'])
            <div class="min-w-0">
                <p class="truncate text-[14px] font-bold">{{ $other->name }}</p>
                <p class="truncate text-[12px] text-[#5b6770]">{{ $other->campus ?? 'Mahasiswa' }}</p>
            </div>
        </div>

        <fieldset class="mt-4">
            <legend class="mb-2 text-[14px] font-extrabold">Alasan</legend>
            <div class="space-y-2">
                @foreach ($userReasons as $key => [$label, $description])
                    <label class="block cursor-pointer">
                        <input type="radio" name="reason" value="{{ $key }}" @checked(old('reason') === $key) class="peer sr-only">
                        <span class="flex items-start gap-3 rounded-[16px] border-2 border-[#e1ece6] bg-white px-3.5 py-2.5 transition peer-checked:border-[#00523f] peer-checked:bg-[#f3f8f5] peer-focus-visible:ring-2 peer-focus-visible:ring-[#00523f]/30 [&_[data-dot]]:border-[#9cc4b3] peer-checked:[&_[data-dot]]:border-[5px] peer-checked:[&_[data-dot]]:border-[#00523f]">
                            <span data-dot class="mt-0.5 size-[18px] shrink-0 rounded-full border-2 bg-white transition" aria-hidden="true"></span>
                            <span>
                                <span class="block text-[14px] font-bold">{{ $label }}</span>
                                <span class="block text-[12px] leading-snug text-[#5b6770]">{{ $description }}</span>
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('reason')
                <p class="mt-2 text-[13px] font-medium text-[#a12b2b]">{{ $message }}</p>
            @enderror
        </fieldset>

        <label for="user-report-note" class="mt-4 block text-[14px] font-extrabold">Catatan <span class="font-semibold text-[#5b6770]">(opsional)</span></label>
        <textarea id="user-report-note" name="note" rows="3" maxlength="500" placeholder="Ceritakan singkat yang terjadi" class="mt-2 block w-full rounded-[20px] border-2 bg-[#e4eee9] px-4 py-3 text-[14px] outline-none focus:bg-white focus:ring-0 {{ $errors->has('note') ? 'border-[#dc2626]' : 'border-transparent focus:border-[#00523f]' }}">{{ old('note') }}</textarea>
        @error('note')
            <p class="mt-2 text-[13px] font-medium text-[#a12b2b]">{{ $message }}</p>
        @enderror

        <label class="mt-3 flex cursor-pointer items-center gap-2.5 text-[14px] font-semibold">
            <input type="checkbox" name="also_block" value="1" @checked(old('also_block')) class="size-[18px] rounded accent-[#00523f]">
            Blokir {{ $other->name }} juga
        </label>
        <p class="mt-2 text-[12px] text-[#5b6770]">Laporan hanya dilihat admin. Admin dapat melihat percakapan ini untuk meninjau laporan.</p>

        <button type="submit" class="mt-4 h-12 w-full cursor-pointer rounded-full bg-[#a12b2b] text-[15px] font-extrabold text-white transition hover:bg-[#8a2323]">Kirim laporan</button>
    </form>
</dialog>
