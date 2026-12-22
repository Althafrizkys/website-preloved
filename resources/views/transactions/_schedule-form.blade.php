{{-- Form tanggal dan jam COD untuk penjual: dipakai saat konfirmasi dan saat mengubah jadwal. --}}
@php
    $current = $transaction->transaction_status === 'dijadwalkan' ? $transaction->scheduled_at?->format('Y-m-d\TH:i') : null;
@endphp

<form method="POST" action="{{ $action }}" class="rounded-[24px] border border-[#e1ece6] bg-white p-4 sm:col-span-2 sm:p-5">
    @csrf
    <label for="jadwal" class="block text-[15px] font-extrabold text-[#00382a]">{{ $heading }}</label>
    <p id="jadwal-help" class="mt-0.5 text-[13px] text-[#5b6770]">Sepakati dulu lewat chat. Kamu dan pembeli mendapat pengingat sehari sebelumnya.</p>
    <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
        <input
            id="jadwal"
            name="jadwal"
            type="datetime-local"
            required
            min="{{ now()->format('Y-m-d\TH:i') }}"
            max="{{ now()->addDays(\App\Http\Controllers\TransactionController::MAX_SCHEDULE_DAYS)->format('Y-m-d\TH:i') }}"
            value="{{ is_string(old('jadwal')) ? old('jadwal') : $current }}"
            aria-describedby="jadwal-help"
            @error('jadwal') aria-invalid="true" @enderror
            class="h-12 w-full rounded-full border-2 bg-[#e4eee9] px-4 text-[15px] font-bold text-[#1f2933] outline-none focus:border-[#00523f] focus:bg-white {{ $errors->has('jadwal') ? 'border-[#dc2626]' : 'border-transparent' }}"
        >
        <button type="submit" class="h-12 w-full cursor-pointer rounded-full text-[15px] transition {{ $primary ? 'bg-linear-to-r from-[#00523f] to-[#0b8f6c] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] hover:brightness-110' : 'bg-[#e4eee9] font-bold text-[#00523f] hover:bg-[#d6e6de]' }}">{{ $button }}</button>
    </div>
    @error('jadwal')
        <p class="mt-2 text-[13px] font-medium text-[#a12b2b]" role="alert">{{ $message }}</p>
    @enderror
</form>
