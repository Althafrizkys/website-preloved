@php
    $autoOpen = $errors->has('cancel_reason') || $errors->has('cancel_note');
    $readers = match ($cancelRole) {
        'pembeli' => 'penjual',
        'penjual' => 'pembeli',
        default => 'pembeli dan penjual',
    };
@endphp

{{-- Popup alasan pembatalan (gaya sama dengan laporan barang). --}}
<dialog
    data-cancel-dialog
    data-auto-open="{{ $autoOpen ? 'true' : 'false' }}"
    aria-labelledby="cancel-title"
    class="m-0 mt-auto max-h-[92vh] w-full max-w-none overflow-y-auto overscroll-contain rounded-t-[28px] border-0 bg-white p-0 text-[#1f2933] backdrop:bg-[#002f23]/45 sm:m-auto sm:w-[92vw] sm:max-w-[440px] sm:rounded-[28px] sm:shadow-[0_30px_70px_rgba(0,47,35,0.35)]"
>
    <form method="POST" action="{{ route('transactions.cancel', $transaction) }}" class="group p-5 sm:p-6">
        @csrf
        <div class="mx-auto mb-3 h-[5px] w-11 rounded-full bg-[#cfe0d7] sm:hidden" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3">
            <h2 id="cancel-title" class="text-[20px] font-extrabold text-[#00382a]">Kenapa pesanan dibatalkan?</h2>
            <button type="button" data-cancel-close aria-label="Tutup" class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-full bg-[#e4eee9] text-[#00523f] transition hover:bg-[#d6e6de]">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <p class="mt-1 text-[13px] text-[#5b6770]">Pilih satu alasan. Alasan ini akan terlihat oleh {{ $readers }}.</p>

        <fieldset class="mt-4">
            <legend class="sr-only">Alasan pembatalan</legend>
            <div class="space-y-2">
                @foreach (config("seklov.cancel_reasons.{$cancelRole}") as $key => $label)
                    <label class="block cursor-pointer">
                        <input type="radio" name="cancel_reason" value="{{ $key }}" required @checked(old('cancel_reason') === $key) class="peer sr-only">
                        <span class="flex items-center gap-3 rounded-[16px] border-2 border-[#e1ece6] bg-white px-3.5 py-2.5 transition peer-checked:border-[#00523f] peer-checked:bg-[#f3f8f5] peer-focus-visible:ring-2 peer-focus-visible:ring-[#00523f]/30 [&_[data-dot]]:border-[#9cc4b3] peer-checked:[&_[data-dot]]:border-[5px] peer-checked:[&_[data-dot]]:border-[#00523f]">
                            <span data-dot class="size-[18px] shrink-0 rounded-full border-2 bg-white transition" aria-hidden="true"></span>
                            <span class="text-[14px] font-bold">{{ $label }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('cancel_reason')
                <p class="mt-2 text-[13px] font-medium text-[#a12b2b]" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>

        {{-- Hanya tampil saat "Lainnya" dipilih. --}}
        <div class="mt-3 hidden group-has-[input[value=lainnya]:checked]:block">
            <label for="cancel-note" class="block text-[14px] font-extrabold">Tulis alasanmu</label>
            <textarea id="cancel-note" name="cancel_note" rows="2" maxlength="200" placeholder="Contoh: ada keperluan mendadak" class="mt-2 block w-full rounded-[20px] border-2 bg-[#e4eee9] px-4 py-3 text-[14px] outline-none focus:bg-white focus:ring-0 {{ $errors->has('cancel_note') ? 'border-[#dc2626]' : 'border-transparent focus:border-[#00523f]' }}">{{ old('cancel_note') }}</textarea>
            @error('cancel_note')
                <p class="mt-2 text-[13px] font-medium text-[#a12b2b]" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="mt-4 h-12 w-full cursor-pointer rounded-full bg-[#a12b2b] text-[15px] font-extrabold text-white transition hover:bg-[#8a2323]">Batalkan Pesanan</button>
        <button type="button" data-cancel-close class="mt-2 h-12 w-full cursor-pointer rounded-full bg-[#e4eee9] text-[15px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Tidak jadi</button>
    </form>
</dialog>
