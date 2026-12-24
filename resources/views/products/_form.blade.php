@php
    $isEditing = $product !== null;
    $formAction = $isEditing ? route('products.update', $product) : route('products.store');
    $photoMaxCount = config('seklov.products.max_photos');
    $photoMaxMb = (int) (config('seklov.products.photo_max_kb') / 1024);
    $videoMaxMb = (int) (config('seklov.products.video_max_kb') / 1024);
    $negotiableValue = (string) old('is_negotiable', $product?->is_negotiable ? '1' : '0');
    $photoHasError = collect($errors->getBag('default')->keys())
        ->contains(fn ($key) => str_starts_with($key, 'photos'));
    $invalidFieldClass = 'border-[#dc2626] focus:border-[#dc2626]';
    $validFieldClass = 'border-transparent focus:border-[#00523f]';
    $card = 'rounded-[24px] border border-[#e1ece6] bg-white p-5 sm:rounded-[28px] sm:p-6';
    $cardTitle = 'mb-4 flex items-center gap-2.5 text-[18px] font-extrabold text-[#00382a]';
    $step = 'flex size-8 shrink-0 items-center justify-center rounded-full bg-[#dcefe6] text-[14px] font-extrabold text-[#00523f]';
@endphp

<form id="product-form" data-product-form data-max-photos="{{ $photoMaxCount }}" data-photo-draft-scope="{{ auth()->id() }}-{{ $product?->product_id ?? 'new' }}" data-restore-photos="{{ $errors->any() ? 'true' : 'false' }}" class="flex flex-col gap-4 sm:gap-5" method="POST" action="{{ $formAction }}" enctype="multipart/form-data">
    @csrf
    @if ($isEditing)
        @method('PUT')
        <input type="hidden" name="stock_original" value="{{ old('stock_original', $product->stock) }}">
    @endif

    @if ($errors->any())
        <div class="rounded-[18px] bg-[#fdecec] p-4 text-[14px] font-medium text-[#9b3434]" role="alert">
            Periksa kembali isian yang ditandai sebelum menyimpan.
        </div>
    @endif

    <section class="{{ $card }}" aria-labelledby="form-step-media">
    <h3 id="form-step-media" class="{{ $cardTitle }}"><span class="{{ $step }}">1</span> Foto &amp; video</h3>
    <div>
        <div class="mb-2 flex items-center justify-between gap-2">
            <label for="photos" class="text-[14px] font-bold text-[#1f2933]">Foto produk</label>
            <span class="text-[12px] text-[#5b6770]">Minimal 1 foto · Maks. {{ $photoMaxCount }} foto</span>
        </div>
        <div class="rounded-[22px] border-2 border-dashed {{ $photoHasError ? 'border-[#dc2626]' : 'border-[#9cc4b3]' }} bg-[#f3f8f5] p-4">
            @if ($isEditing)
                <div data-existing-media-list class="mb-3 flex flex-wrap gap-2.5">
                    @foreach ($product->media as $media)
                        <div data-existing-media="{{ $media->media_id }}" data-existing-media-type="{{ $media->media_type }}" data-existing-media-size="{{ $media->file_size }}" class="relative size-[84px] overflow-hidden rounded-[18px] bg-[#e4eee9]">
                            @if ($media->media_type === 'foto')
                                <img src="{{ $media->small_url }}" alt="Foto produk" class="size-full object-cover">
                            @else
                                <video src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($media->media_url) }}" class="size-full object-cover"></video>
                                <span class="absolute bottom-1.5 left-1.5 rounded-full bg-black/60 px-2 text-[10px] font-bold text-white">Video</span>
                            @endif
                            <button type="button" data-remove-existing-media="{{ $media->media_id }}" aria-label="Hapus media ini" class="absolute top-1.5 right-1.5 flex size-6 cursor-pointer items-center justify-center rounded-full bg-white/95 text-[15px] leading-none text-[#a12b2b] shadow">×</button>
                        </div>
                    @endforeach
                </div>
            @endif

            <div data-new-photo-preview class="flex flex-wrap gap-2.5"></div>
            <label for="photos" class="mt-3 flex h-12 cursor-pointer items-center justify-center rounded-full bg-white px-5 text-[14px] font-bold text-[#00523f] shadow-[0_0_0_1px_#cfe0d7] transition hover:bg-[#e4eee9]">
                Pilih foto produk
            </label>
            <input id="photos" name="photos[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple class="sr-only" aria-describedby="photo-help photo-count" @if ($photoHasError) aria-invalid="true" @endif>
            <p id="photo-help" class="mt-2 text-[12px] text-[#5b6770]">JPG, PNG, atau WEBP · Maks. {{ $photoMaxMb }} MB per foto.</p>
            <p id="photo-count" data-photo-count class="mt-1 text-[12px] font-semibold text-[#3f5249]" aria-live="polite">0/{{ $photoMaxCount }} foto baru dipilih.</p>
            <p data-photo-limit-warning class="mt-1 hidden text-[12px] font-semibold text-[#7a5600]" role="status"></p>
            <p data-photo-draft-error class="mt-2 hidden text-[12px] text-[#a12b2b]" role="alert">Foto tidak dapat dipulihkan dari penyimpanan browser. Pilih ulang foto sebelum mengirim.</p>
            @error('photos')
                <p class="mt-2 text-[12px] text-[#a12b2b]">{{ $message }}</p>
            @enderror
            @error('photos.*')
                <p class="mt-2 text-[12px] text-[#a12b2b]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="mt-5">
        <div class="mb-2 flex items-center justify-between gap-2">
            <label for="video" class="text-[14px] font-bold text-[#1f2933]">Video detail <span class="font-semibold text-[#6b7a82]">(opsional)</span></label>
            <span class="text-[12px] text-[#5b6770]">Maks. 1 video</span>
        </div>
        <label for="video" class="flex h-12 cursor-pointer items-center justify-center rounded-full border-2 border-dashed {{ $errors->has('video') ? 'border-[#dc2626]' : 'border-[#9cc4b3]' }} bg-[#f3f8f5] px-5 text-[14px] font-bold text-[#00523f] transition hover:border-[#00523f]">Pilih video (MP4, WEBM, MOV)</label>
        <input id="video" name="video" type="file" accept=".mp4,.webm,.mov,video/mp4,video/webm,video/quicktime" class="sr-only" aria-describedby="video-help video-count" @if ($errors->has('video')) aria-invalid="true" @endif>
        <p id="video-help" class="mt-2 text-[12px] text-[#5b6770]">Maks. {{ $videoMaxMb }} MB. Video baru akan menggantikan video lama.</p>
        <div data-new-video-preview class="mt-2"></div>
        <p id="video-count" data-video-count class="mt-1 text-[12px] font-semibold text-[#3f5249]" aria-live="polite">Belum ada video baru.</p>
        @error('video')
            <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
        @enderror
    </div>

    </section>

    <section class="{{ $card }}" aria-labelledby="form-step-info">
    <h3 id="form-step-info" class="{{ $cardTitle }}"><span class="{{ $step }}">2</span> Info barang</h3>
    <div>
        <label for="product_name" class="text-[14px] font-bold text-[#1f2933]">Nama barang</label>
        <input id="product_name" name="product_name" type="text" maxlength="{{ config('seklov.products.name_max') }}" value="{{ old('product_name', $product?->product_name) }}" placeholder="Contoh: Jaket kampus ukuran M" class="mt-2 block h-12 w-full rounded-full border-2 bg-[#e4eee9] {{ $errors->has('product_name') ? $invalidFieldClass : $validFieldClass }} px-5 text-[15px] outline-none focus:bg-white focus:ring-0" @if ($errors->has('product_name')) aria-invalid="true" @endif>
        <p class="mt-1 text-[12px] text-[#5b6770]">Tulis nama yang mudah dicari, termasuk merek atau ukuran bila relevan.</p>
        @error('product_name')
            <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
        @enderror
    </div>

    <div class="mt-4">
        <label for="price" class="text-[14px] font-bold text-[#1f2933]">Harga barang</label>
        <div class="mt-2 flex h-12 items-center rounded-full border-2 bg-[#e4eee9] px-5 transition focus-within:bg-white {{ $errors->has('price') ? 'border-[#dc2626]' : 'border-transparent focus-within:border-[#00523f]' }}">
            <span class="mr-2 text-[14px] font-bold text-[#5b6770]">Rp</span>
            <input id="price" name="price" type="text" inputmode="numeric" autocomplete="off" data-rupiah value="{{ \App\Support\Rupiah::format(old('price', $product ? (int) $product->price : '')) }}" placeholder="Contoh: 150.000" class="min-w-0 flex-1 border-0 bg-transparent text-[15px] outline-none focus:ring-0" @if ($errors->has('price')) aria-invalid="true" @endif>
        </div>
        <p class="mt-1 text-[12px] text-[#5b6770]">Masukkan harga dalam Rupiah. Batas Rp {{ number_format(config('seklov.products.price_min'), 0, ',', '.') }}–Rp {{ number_format(config('seklov.products.price_max'), 0, ',', '.') }}.</p>
        @error('price')
            <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
        @enderror
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div>
            <label for="stock" class="text-[14px] font-bold text-[#1f2933]">Stok barang</label>
            <input id="stock" name="stock" type="number" min="{{ $isEditing ? 0 : 1 }}" max="2147483647" step="1" required value="{{ old('stock', $product?->stock) }}" placeholder="Contoh: 5" class="mt-2 block h-12 w-full rounded-full border-2 bg-[#e4eee9] {{ $errors->has('stock') ? $invalidFieldClass : $validFieldClass }} px-5 text-[15px] outline-none focus:bg-white focus:ring-0" @if ($errors->has('stock')) aria-invalid="true" @endif>
            <p class="mt-1 text-[12px] text-[#5b6770]">{{ $isEditing ? 'Gunakan 0 bila stok habis; stok positif mengaktifkan kembali barang terjual.' : 'Jumlah unit yang tersedia untuk dibeli.' }}</p>
            @error('stock')
                <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="is_negotiable" class="text-[14px] font-bold text-[#1f2933]">Negosiasi harga</label>
            <select id="is_negotiable" name="is_negotiable" required class="mt-2 block h-12 w-full rounded-full border-2 bg-[#e4eee9] {{ $errors->has('is_negotiable') ? $invalidFieldClass : $validFieldClass }} cursor-pointer px-5 text-[15px] outline-none focus:bg-white focus:ring-0" @if ($errors->has('is_negotiable')) aria-invalid="true" @endif>
                <option value="0" @selected($negotiableValue === '0')>Tidak bisa nego</option>
                <option value="1" @selected($negotiableValue === '1')>Bisa nego</option>
            </select>
            <p class="mt-1 text-[12px] text-[#5b6770]">Pilih apakah pembeli dapat mengirim tawaran harga.</p>
            @error('is_negotiable')
                <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="mt-4">
        <label for="category_id" class="text-[14px] font-bold text-[#1f2933]">Kategori</label>
        <select id="category_id" name="category_id" class="mt-2 block h-12 w-full rounded-full border-2 bg-[#e4eee9] {{ $errors->has('category_id') ? $invalidFieldClass : $validFieldClass }} cursor-pointer px-5 text-[15px] outline-none focus:bg-white focus:ring-0" @if ($errors->has('category_id')) aria-invalid="true" @endif>
            <option value="">Pilih kategori barang</option>
            @foreach ($categories as $category)
                <option value="{{ $category->category_id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->category_id)>{{ $category->category_name }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-[12px] text-[#5b6770]">Pilih kategori yang paling sesuai dengan barang.</p>
        @error('category_id')
            <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
        @enderror
    </div>

    </section>

    <section class="{{ $card }}" aria-labelledby="form-step-condition">
    <h3 id="form-step-condition" class="{{ $cardTitle }}"><span class="{{ $step }}">3</span> Kondisi &amp; deskripsi</h3>
    <div>
        <label for="condition" class="text-[14px] font-bold text-[#1f2933]">Kondisi barang</label>
        <select id="condition" name="condition" class="mt-2 block h-12 w-full rounded-full border-2 bg-[#e4eee9] {{ $errors->has('condition') ? $invalidFieldClass : $validFieldClass }} cursor-pointer px-5 text-[15px] outline-none focus:bg-white focus:ring-0" @if ($errors->has('condition')) aria-invalid="true" @endif>
            <option value="">Pilih kondisi barang</option>
            @foreach (config('seklov.products.conditions') as $condition)
                <option value="{{ $condition }}" @selected(old('condition', $product?->condition) === $condition)>{{ $condition }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-[12px] text-[#5b6770]">Pilih kondisi yang paling jujur menggambarkan barang.</p>
        @error('condition')
            <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
        @enderror
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div>
            <label for="size" class="text-[14px] font-bold text-[#1f2933]">Ukuran <span class="font-semibold text-[#6b7a82]">(opsional)</span></label>
            <input id="size" name="size" type="text" value="{{ old('size', $product?->size) }}" placeholder="Contoh: M, 38, 15 inci" class="mt-2 block h-12 w-full rounded-full border-2 bg-[#e4eee9] {{ $errors->has('size') ? $invalidFieldClass : $validFieldClass }} px-5 text-[15px] outline-none focus:bg-white focus:ring-0" @if ($errors->has('size')) aria-invalid="true" @endif>
            <p class="mt-1 text-[12px] text-[#5b6770]">Isi ukuran pakaian, sepatu, atau dimensi barang.</p>
            @error('size')
                <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
            @enderror
        </div>
        <div>
            @php
                $usageRaw = (string) ($product?->usage_period ?? '');
                preg_match('/^\s*(\d+)\s*(hari|minggu|bulan|tahun)?\s*$/iu', $usageRaw, $usageMatch);
                $usageAmount = old('usage_period_amount', $usageMatch[1] ?? '');
                $usageUnit = old('usage_period_unit', isset($usageMatch[2]) && $usageMatch[2] !== '' ? strtolower($usageMatch[2]) : 'bulan');
                $usageError = $errors->has('usage_period') || $errors->has('usage_period_amount') || $errors->has('usage_period_unit');
            @endphp
            <label for="usage_period_amount" class="text-[14px] font-bold text-[#1f2933]">Lama pemakaian <span class="font-semibold text-[#6b7a82]">(opsional)</span></label>
            <div class="mt-2 flex h-12 items-center rounded-full border-2 bg-[#e4eee9] transition focus-within:bg-white {{ $usageError ? 'border-[#dc2626]' : 'border-transparent focus-within:border-[#00523f]' }}">
                <input id="usage_period_amount" name="usage_period_amount" type="number" inputmode="numeric" min="1" max="99" step="1" value="{{ $usageAmount }}" placeholder="Contoh: 6" class="h-full min-w-0 flex-1 rounded-l-full border-0 bg-transparent pl-5 text-[15px] outline-none focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" @if ($usageError) aria-invalid="true" @endif>
                <label for="usage_period_unit" class="sr-only">Satuan lama pemakaian</label>
                <select id="usage_period_unit" name="usage_period_unit" class="h-9 shrink-0 cursor-pointer rounded-full border-0 bg-white py-0 pr-8 pl-3.5 supports-[appearance:base-select]:pr-3 text-[14px] font-bold text-[#00523f] shadow-[0_0_0_1px_#cfe0d7] outline-none focus:ring-2 focus:ring-[#00523f]/30 mr-1.5">
                    @foreach (config('seklov.products.usage_units') as $unit)
                        <option value="{{ $unit }}" @selected($usageUnit === $unit)>{{ ucfirst($unit) }}</option>
                    @endforeach
                </select>
            </div>
            @if ($usageRaw !== '' && empty($usageMatch))
                <p class="mt-1 text-[12px] font-semibold text-[#7a5600]">Sebelumnya tertulis "{{ $usageRaw }}". Isi ulang dengan angka dan satuan.</p>
            @endif
            <p class="mt-1 text-[12px] text-[#5b6770]">Isi angka lalu pilih hari, minggu, bulan, atau tahun.</p>
            @foreach (['usage_period_amount', 'usage_period_unit'] as $usageField)
                @error($usageField)
                    <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
                @enderror
            @endforeach
            @error('usage_period')
                <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="mt-4">
        <label for="defects" class="text-[14px] font-bold text-[#1f2933]">Kekurangan / minus <span class="font-semibold text-[#6b7a82]">(jika ada)</span></label>
        <textarea id="defects" name="defects" rows="2" placeholder="Contoh: Ada gores kecil di sisi kanan." class="mt-2 block w-full rounded-[22px] border-2 bg-[#e4eee9] {{ $errors->has('defects') ? $invalidFieldClass : $validFieldClass }} px-5 py-3.5 text-[15px] outline-none focus:bg-white focus:ring-0" @if ($errors->has('defects')) aria-invalid="true" @endif>{{ old('defects', $product?->defects) }}</textarea>
        <p class="mt-1 text-[12px] text-[#5b6770]">Wajib dijelaskan bila kondisi barang “Ada kekurangan”.</p>
        @error('defects')
            <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
        @enderror
    </div>

    <div class="mt-4">
        <label for="description" class="text-[14px] font-bold text-[#1f2933]">Deskripsi barang</label>
        <textarea id="description" name="description" rows="4" maxlength="{{ config('seklov.products.description_max') }}" placeholder="Ceritakan bahan, fungsi, keadaan, dan hal penting lainnya. Contoh: Jaket bahan fleece, dipakai sekitar 6 bulan, resleting berfungsi baik." class="mt-2 block w-full rounded-[22px] border-2 bg-[#e4eee9] {{ $errors->has('description') ? $invalidFieldClass : $validFieldClass }} px-5 py-3.5 text-[15px] leading-6 outline-none focus:bg-white focus:ring-0" @if ($errors->has('description')) aria-invalid="true" @endif>{{ old('description', $product?->description) }}</textarea>
        <p class="mt-1 text-[12px] text-[#5b6770]">Minimal {{ config('seklov.products.description_min') }} karakter. Sebutkan keadaan dan detail yang akan ditanyakan pembeli.</p>
        @error('description')
            <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p>
        @enderror
    </div>

    </section>

    <div class="flex flex-wrap gap-3">
        <button type="submit" class="h-[52px] flex-1 cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-8 text-[16px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110 sm:flex-none">
            {{ $isEditing ? 'Simpan Perubahan' : 'Jual Sekarang' }}
        </button>
        <a href="{{ $isEditing ? route('products.show', $product) : route('home') }}" class="inline-flex h-[52px] items-center justify-center rounded-full bg-[#e4eee9] px-7 text-[15px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Batal</a>
    </div>
</form>
