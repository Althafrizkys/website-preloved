@php
    $w = $wishlist ?? null;
    $input = 'h-12 w-full rounded-full border-2 border-transparent bg-[#e4eee9] px-5 text-[15px] text-[#1f2933] outline-none placeholder:text-[#6b7a82] focus:border-[#00523f] focus:bg-white focus:ring-0';
    $label = 'mb-1.5 block text-[14px] font-bold text-[#1f2933]';
    $error = 'mt-1.5 text-[13px] font-medium text-[#a12b2b]';
@endphp

<form method="POST" action="{{ $w ? route('wishlist.update', $w) : route('wishlist.store') }}" enctype="multipart/form-data"
      class="mx-auto max-w-xl space-y-5 rounded-[28px] border border-[#e1ece6] bg-white p-5 shadow-[0_10px_28px_rgba(0,47,35,0.06)] sm:p-7">
    @csrf
    @if ($w)
        @method('PUT')
    @endif

    <div>
        <label for="item_name" class="{{ $label }}">Nama barang</label>
        <input id="item_name" type="text" name="item_name" value="{{ old('item_name', $w?->item_name) }}" placeholder="Contoh: Kemeja flanel ukuran M" class="{{ $input }}">
        @error('item_name') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="category_id" class="{{ $label }}">Kategori</label>
            <select id="category_id" name="category_id" class="{{ $input }}">
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->category_id }}" @selected((string) old('category_id', $w?->category_id) === (string) $category->category_id)>{{ $category->category_name }}</option>
                @endforeach
            </select>
            @error('category_id') <p class="{{ $error }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="condition" class="{{ $label }}">Kondisi yang dicari</label>
            <select id="condition" name="condition" class="{{ $input }}">
                <option value="">Pilih kondisi</option>
                @foreach ($conditions as $condition)
                    <option value="{{ $condition }}" @selected(old('condition', $w?->condition) === $condition)>{{ $condition }}</option>
                @endforeach
            </select>
            @error('condition') <p class="{{ $error }}">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="budget" class="{{ $label }}">Budget maksimal</label>
        <div class="flex h-12 items-center overflow-hidden rounded-full border-2 border-transparent bg-[#e4eee9] transition focus-within:border-[#00523f] focus-within:bg-white">
            <span class="flex h-full items-center pr-1 pl-5 text-[14px] font-bold text-[#5b6770]">Rp</span>
            <input id="budget" type="text" name="budget" inputmode="numeric" autocomplete="off" data-rupiah data-rupiah-max="9999999999" value="{{ \App\Support\Rupiah::format(old('budget', $w ? (int) $w->budget : '')) }}" placeholder="0" class="h-full w-full min-w-0 border-0 bg-transparent px-2 text-[15px] outline-none focus:ring-0">
        </div>
        @error('budget') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="description" class="{{ $label }}">Deskripsi (opsional)</label>
        <textarea id="description" name="description" rows="3" placeholder="Ukuran, warna, atau detail lain" class="w-full rounded-[22px] border-2 border-transparent bg-[#e4eee9] px-5 py-3.5 text-[15px] outline-none placeholder:text-[#6b7a82] focus:border-[#00523f] focus:bg-white focus:ring-0">{{ old('description', $w?->description) }}</textarea>
        @error('description') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <span class="{{ $label }}">Foto referensi (opsional)</span>

        <input id="image" type="file" name="image" accept="image/*" class="peer sr-only">
        <label for="image" class="relative flex aspect-[4/3] cursor-pointer items-center justify-center overflow-hidden rounded-[22px] border-2 border-dashed border-[#9cc4b3] bg-[#f3f8f5] transition hover:border-[#00523f] peer-focus-visible:border-[#00523f]">
            <img id="image-preview" alt="Pratinjau foto"
                 @if ($w?->image) src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($w->image) }}" @endif
                 class="{{ $w?->image ? '' : 'hidden ' }}absolute inset-0 size-full object-cover">
            <span id="image-placeholder" class="{{ $w?->image ? 'hidden ' : '' }}flex flex-col items-center gap-2 px-4 text-center text-[14px] font-semibold text-[#00523f]">
                <svg class="size-9 text-[#00523f]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M4 16v2.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V16" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                </svg>
                Klik untuk pilih foto (maks. 2 MB)
            </span>
        </label>
        <p id="image-hint" class="mt-1.5 text-[12px] text-[#5b6770]">{{ $w?->image ? 'Klik gambar untuk mengganti foto.' : '' }}</p>
        @error('image') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    @unless ($w)
        <div>
            <label for="durasi" class="{{ $label }}">Berlaku selama</label>
            <select id="durasi" name="durasi" class="{{ $input }}">
                @foreach ([7 => '7 hari', 14 => '14 hari', 30 => '30 hari', 'selamanya' => 'Selamanya'] as $value => $text)
                    <option value="{{ $value }}" @selected((string) old('durasi', 30) === (string) $value)>{{ $text }}</option>
                @endforeach
            </select>
            @error('durasi') <p class="{{ $error }}">{{ $message }}</p> @enderror
        </div>
    @endunless

    <div class="flex flex-wrap items-center gap-3 pt-2">
        <button type="submit" class="h-12 flex-1 cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-8 text-[15px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110 sm:flex-none">Simpan</button>
        <a href="{{ route('profile.me', ['tab' => 'wishlist']) }}" class="inline-flex h-12 items-center rounded-full bg-[#e4eee9] px-6 text-[14px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Batal</a>
    </div>
</form>

<script nonce="{{ Vite::cspNonce() }}">
    (function () {
        const input = document.getElementById('image');
        const preview = document.getElementById('image-preview');
        const placeholder = document.getElementById('image-placeholder');
        const hint = document.getElementById('image-hint');
        const MAX_BYTES = 2 * 1024 * 1024;
        if (!input) return;

        const showHint = (text, isError) => {
            hint.textContent = text;
            hint.classList.toggle('text-[#a12b2b]', isError);
            hint.classList.toggle('text-[#5b6770]', !isError);
        };

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;

            if (file.size > MAX_BYTES) {
                input.value = '';
                showHint('Ukuran foto melebihi 2 MB, pilih foto yang lebih kecil.', true);
                return;
            }

            if (preview.dataset.blob) URL.revokeObjectURL(preview.dataset.blob);
            const url = URL.createObjectURL(file);
            preview.dataset.blob = url;
            preview.src = url;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
            showHint(file.name + ' · klik gambar untuk mengganti.', false);
        });
    })();
</script>