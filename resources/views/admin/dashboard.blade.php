@php
    $sections = [
        'ringkasan' => ['Ringkasan', 'Angka utama dan transaksi terbaru.'],
        'titik-cod' => ['Titik COD', 'Kelola lokasi pertemuan COD resmi untuk kampus UNSIKA dan UBP.'],
        'produk' => ['Produk', 'Moderasi produk penjual. Hapus produk yang melanggar aturan.'],
        'transaksi' => ['Transaksi', 'Pantau transaksi COD antar mahasiswa beserta titik temu dan statusnya.'],
        'pengguna' => ['Pengguna', 'Atur hak akses admin atau nonaktifkan akun bermasalah.'],
        'laporan' => ['Laporan', 'Laporan barang dan pengguna dari mahasiswa, dikelompokkan supaya mudah ditinjau.'],
    ];
    $sectionUrl = fn (string $key) => route('admin.dashboard', ['bagian' => $key]);

    $card = 'rounded-[24px] border border-[#e1ece6] bg-white p-4 sm:rounded-[28px] sm:p-5';
    $field = 'h-11 w-full min-w-0 rounded-full border-2 border-transparent bg-white px-4 text-[14px] text-[#1f2933] shadow-[0_0_0_1px_#e1ece6] outline-none transition placeholder:text-[#8a979e] focus:border-[#00523f] sm:w-auto';
    $fieldSoft = 'h-11 w-full rounded-full border-2 border-transparent bg-[#e4eee9] px-4 text-[14px] text-[#1f2933] outline-none transition placeholder:text-[#8a979e] focus:border-[#00523f] focus:bg-white';
    $btnDark = 'inline-flex h-11 cursor-pointer items-center justify-center rounded-full bg-[#00523f] px-5 text-[14px] font-bold text-white transition hover:bg-[#006c52]';
    $btnSoft = 'inline-flex h-10 cursor-pointer items-center justify-center rounded-full bg-[#e4eee9] px-4 text-[13px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]';
    $btnDanger = 'inline-flex h-10 cursor-pointer items-center justify-center rounded-full border-2 border-[#e8c9c9] bg-white px-4 text-[13px] font-bold text-[#a12b2b] transition hover:bg-[#fdecec]';
    $th = 'px-3 py-2.5 text-[12px] font-bold text-[#5b6770]';
    $td = 'px-3 py-3 align-middle';
    $label = 'mb-1.5 block text-[13px] font-bold text-[#1f2933]';
    $chip = fn (string $tone) => 'inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-[12px] font-bold '.match ($tone) {
        'green' => 'bg-[#dcefe6] text-[#00523f]',
        'blue' => 'bg-[#e0efff] text-[#0b5394]',
        'red' => 'bg-[#fdecec] text-[#9b3434]',
        'yellow' => 'bg-[#fff3d6] text-[#7a5600]',
        default => 'bg-[#e4eee9] text-[#3f5249]',
    };
    $txChip = function ($tx) use ($chip) {
        $raw = strtolower((string) ($tx->transaction_status ?? ''));
        return match (true) {
            in_array($raw, ['selesai', 'completed', 'done']) => [$chip('green'), 'Selesai'],
            in_array($raw, ['dijadwalkan', 'confirmed', 'scheduled', 'processing']) => [$chip('blue'), 'Dijadwalkan COD'],
            in_array($raw, ['dibatalkan', 'cancelled', 'canceled', 'rejected']) => [$chip('red'), 'Dibatalkan'],
            default => [$chip('yellow'), 'Menunggu Konfirmasi'],
        };
    };
    $stats += ['pending_transactions' => 0, 'pending_product_reports' => 0, 'pending_user_reports' => 0];
    $stats['pending_reports'] = $stats['pending_product_reports'] + $stats['pending_user_reports'];
    $reportKind ??= 'barang';
    $userReportGroups ??= collect();
    $reportConversations ??= collect();
    $reportGroups ??= collect();
    $reportStatus ??= 'baru';
    $tiles = [
        ['pengguna', 'Pengguna', $stats['total_users'], $stats['active_users'].' aktif · '.$stats['inactive_users'].' nonaktif · '.$stats['total_admins'].' admin'],
        ['titik-cod', 'Titik COD', $stats['total_meeting_points'], $stats['active_meeting_points'].' titik aktif'],
        ['produk', 'Produk', $stats['total_products'], $stats['available_products'].' tersedia'],
        ['transaksi', 'Transaksi COD', $stats['total_transactions'], $stats['pending_transactions'].' menunggu konfirmasi'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard admin · {{ $sections[$bagian][0] }} | Seklov</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-page-transition />
</head>
<body class="m-0 min-h-screen bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased lg:flex">
    {{-- Sidebar (desktop) / bar atas (HP & tablet) --}}
    <aside class="bg-linear-to-b from-[#002f23] to-[#00523f] text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-[248px] lg:shrink-0 lg:flex-col lg:px-3.5 lg:py-5">
        <div class="flex items-center gap-3 px-4 pt-4 lg:px-1.5 lg:pt-0 lg:pb-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-seklov.png') }}" alt="" class="size-9 rounded-[11px] shadow-[0_0_0_1px_rgba(255,255,255,0.3)]">
                <span>
                    <span class="block text-[18px] leading-tight font-extrabold">Seklov</span>
                    <span class="block text-[12px] text-[#b7f0dc]">Dashboard admin</span>
                </span>
            </a>
            <div class="ml-auto flex items-center gap-2 lg:hidden">
                <a href="{{ route('home') }}" class="inline-flex h-9 items-center rounded-full bg-white/14 px-3.5 text-[13px] font-bold">Beranda</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="h-9 cursor-pointer rounded-full bg-[#fdecec] px-3.5 text-[13px] font-bold text-[#a12b2b]">Keluar</button>
                </form>
            </div>
        </div>

        <nav aria-label="Menu admin" class="flex gap-1.5 overflow-x-auto px-4 py-3 lg:flex-col lg:overflow-visible lg:p-0">
            @foreach ($sections as $key => [$name])
                <a href="{{ $sectionUrl($key) }}" @if ($bagian === $key) aria-current="page" @endif
                   class="flex h-10 shrink-0 items-center gap-2 rounded-full px-4 text-[14px] font-bold whitespace-nowrap transition lg:h-11 {{ $bagian === $key ? 'bg-[#b7f0dc] text-[#00382a]' : 'text-white/85 hover:bg-white/10' }}">
                    {{ $name }}
                    @if ($key === 'transaksi' && $stats['pending_transactions'] > 0)
                        <span class="ml-auto rounded-full bg-[#fff3d6] px-2 text-[11px] leading-5 font-extrabold text-[#7a5600]" title="Menunggu konfirmasi">{{ $stats['pending_transactions'] }}</span>
                    @endif
                    @if ($key === 'laporan' && $stats['pending_reports'] > 0)
                        <span class="ml-auto rounded-full bg-[#fdecec] px-2 text-[11px] leading-5 font-extrabold text-[#9b3434]" title="Laporan baru">{{ $stats['pending_reports'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="mt-auto hidden rounded-[20px] bg-white/8 p-3 lg:block">
            <p class="truncate text-[13px] font-extrabold">{{ auth()->user()->name }}</p>
            <p class="truncate text-[12px] text-white/70">{{ auth()->user()->email }}</p>
            <div class="mt-2.5 flex gap-1.5">
                <a href="{{ route('home') }}" class="inline-flex h-9 flex-1 items-center justify-center rounded-full bg-white/14 text-[13px] font-bold transition hover:bg-white/20">Beranda</a>
                <form action="{{ route('logout') }}" method="POST" class="flex-1">
                    @csrf
                    <button type="submit" class="h-9 w-full cursor-pointer rounded-full bg-[#fdecec] text-[13px] font-bold text-[#a12b2b]">Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    <main class="min-w-0 flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7">
        <div class="mx-auto max-w-[1180px]">
            <h1 class="text-[24px] leading-tight font-extrabold text-[#00382a] sm:text-[28px]">{{ $bagian === 'ringkasan' ? 'Ringkasan' : $sections[$bagian][0] }}</h1>
            <p class="mt-1 text-[14px] text-[#5b6770]">{{ $sections[$bagian][1] }}</p>

            @if (session('success'))
                <p role="status" class="mt-4 rounded-[18px] bg-[#dcefe6] px-4 py-3 text-[14px] font-medium text-[#00523f]">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="mt-4 rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]">{{ session('error') }}</p>
            @endif
            @if ($errors->any())
                <ul role="alert" class="mt-4 list-inside list-disc rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            {{-- Kotak angka --}}
            <div class="mt-5 grid grid-cols-2 gap-3 xl:grid-cols-4">
                @foreach ($tiles as [$key, $name, $value, $sub])
                    <a href="{{ $sectionUrl($key) }}" class="rounded-[22px] p-4 transition hover:-translate-y-0.5 {{ $key === 'transaksi' && $stats['pending_transactions'] > 0 ? 'bg-[#fff3d6]' : 'bg-white shadow-[inset_0_0_0_1px_#e1ece6]' }} {{ $bagian === $key ? 'ring-2 ring-[#00523f]' : '' }}">
                        <p class="text-[13px] font-bold text-[#5b6770]">{{ $name }}</p>
                        <p class="mt-1 text-[28px] leading-none font-extrabold text-[#00382a]">{{ $value }}</p>
                        <p class="mt-1.5 text-[12px] text-[#5b6770]">{{ $sub }}</p>
                    </a>
                @endforeach
            </div>

            {{-- ===================== RINGKASAN ===================== --}}
            @if ($bagian === 'ringkasan')
                <section class="{{ $card }} mt-5" aria-labelledby="recent-tx-title">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="recent-tx-title" class="text-[19px] font-extrabold text-[#00382a]">Transaksi terbaru</h2>
                        <a href="{{ $sectionUrl('transaksi') }}" class="{{ $btnSoft }}">Lihat semua transaksi</a>
                    </div>
                    <ul class="mt-3 divide-y divide-[#edf3ef]">
                        @forelse ($transactions->take(5) as $tx)
                            @php
                                [$chipClass, $chipText] = $txChip($tx);
                            @endphp
                            <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[14px] font-bold">{{ $tx->items->first()?->product?->product_name ?? 'Produk tidak tersedia' }}</p>
                                    <p class="text-[12px] text-[#5b6770]">{{ $tx->buyer->name ?? '-' }} → {{ $tx->seller->name ?? '-' }} · {{ $tx->meetingPoint->point_name ?? 'Titik belum ditentukan' }}</p>
                                </div>
                                <span class="text-[14px] font-extrabold text-[#00523f]">Rp {{ number_format((float) ($tx->total_price ?? 0), 0, ',', '.') }}</span>
                                <span class="{{ $chipClass }}">{{ $chipText }}</span>
                            </li>
                        @empty
                            <li class="py-6 text-center text-[14px] text-[#5b6770]">Belum ada transaksi COD yang tercatat.</li>
                        @endforelse
                    </ul>
                </section>
            @endif

            {{-- ===================== TITIK COD ===================== --}}
            @if ($bagian === 'titik-cod')
                <section class="{{ $card }} mt-5" aria-labelledby="add-point-title">
                    <h2 id="add-point-title" class="text-[17px] font-extrabold text-[#00382a]">Tambah titik COD</h2>
                    <form action="{{ route('admin.meeting-points.store') }}" method="POST" class="mt-3 grid gap-3 md:grid-cols-12 md:items-end">
                        @csrf
                        <div class="md:col-span-2">
                            <label for="new-campus" class="{{ $label }}">Kampus</label>
                            <select id="new-campus" name="campus" required class="{{ $fieldSoft }} cursor-pointer">
                                <option value="UNSIKA" @selected(old('campus') === 'UNSIKA')>UNSIKA</option>
                                <option value="UBP" @selected(old('campus') === 'UBP')>UBP</option>
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label for="new-point-name" class="{{ $label }}">Nama titik COD</label>
                            <input id="new-point-name" type="text" name="point_name" value="{{ old('point_name') }}" required placeholder="Contoh: Depan Gedung Rektorat" class="{{ $fieldSoft }}">
                        </div>
                        <div class="md:col-span-4">
                            <label for="new-point-desc" class="{{ $label }}">Deskripsi / patokan lokasi</label>
                            <input id="new-point-desc" type="text" name="address_description" value="{{ old('address_description') }}" required placeholder="Contoh: Tangga lobi utama dekat pos satpam" class="{{ $fieldSoft }}">
                        </div>
                        <div class="flex items-center justify-between gap-3 md:col-span-3 md:justify-end">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-[14px] font-semibold">
                                <input type="checkbox" name="is_active" value="1" checked class="size-4 rounded accent-[#00523f]">
                                Aktif
                            </label>
                            <button type="submit" class="{{ $btnDark }}">+ Tambah titik</button>
                        </div>
                    </form>
                </section>

                <section class="{{ $card }} mt-4" aria-labelledby="points-title">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <h2 id="points-title" class="text-[17px] font-extrabold text-[#00382a]">Daftar titik COD</h2>
                        <div class="flex flex-wrap gap-2">
                            <input type="search" id="pointSearchInput" value="{{ $pointSearch ?? '' }}" placeholder="Cari titik COD / patokan..." aria-label="Cari titik COD" class="{{ $field }} sm:w-[240px]">
                            <select id="campusFilterSelect" aria-label="Filter kampus" class="{{ $field }} cursor-pointer">
                                <option value="" @selected(($campusFilter ?? '') === '')>Semua kampus</option>
                                <option value="UNSIKA" @selected(($campusFilter ?? '') === 'UNSIKA')>UNSIKA</option>
                                <option value="UBP" @selected(($campusFilter ?? '') === 'UBP')>UBP</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[720px] border-collapse text-left">
                            <thead><tr>
                                <th class="{{ $th }}">Kampus</th><th class="{{ $th }}">Nama titik COD</th><th class="{{ $th }}">Deskripsi lokasi</th><th class="{{ $th }}">Status</th><th class="{{ $th }} text-right">Aksi</th>
                            </tr></thead>
                            <tbody id="meetingPointsTableBody" class="text-[14px]">
                                @forelse ($meetingPoints as $point)
                                    <tr class="meeting-point-row border-t border-[#edf3ef]" data-campus="{{ strtolower($point->campus) }}" data-search="{{ strtolower($point->campus . ' ' . $point->point_name . ' ' . $point->address_description) }}">
                                        <td class="{{ $td }} font-extrabold text-[#00523f]">{{ $point->campus }}</td>
                                        <td class="{{ $td }} font-bold">{{ $point->point_name }}</td>
                                        <td class="{{ $td }} text-[13px] text-[#3f5249]">{{ $point->address_description }}</td>
                                        <td class="{{ $td }}"><span class="{{ $point->is_active ? $chip('green') : $chip('grey') }}">{{ $point->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        <td class="{{ $td }} text-right">
                                            <div class="inline-flex items-center gap-2">
                                                <button type="button" data-id="{{ $point->meeting_point_id }}" data-campus="{{ $point->campus }}" data-name="{{ $point->point_name }}" data-description="{{ $point->address_description }}" data-active="{{ $point->is_active ? '1' : '0' }}" data-edit-point class="{{ $btnSoft }}">Edit</button>
                                                <form action="{{ route('admin.meeting-points.destroy', $point) }}" method="POST" data-confirm="Hapus titik COD {{ $point->point_name }}?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="{{ $btnDanger }}">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="emptyServerRow"><td colspan="5" class="py-8 text-center text-[14px] text-[#5b6770]">Belum ada titik COD kampus terdaftar.</td></tr>
                                @endforelse
                                <tr id="emptyFilterRow" style="display: none;"><td colspan="5" class="py-8 text-center text-[14px] text-[#5b6770]">Tidak ada titik COD yang cocok dengan kata kunci atau kampus yang dipilih.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- ===================== PRODUK ===================== --}}
            @if ($bagian === 'produk')
                <section class="{{ $card }} mt-5" aria-labelledby="products-title">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 id="products-title" class="text-[17px] font-extrabold text-[#00382a]">Moderasi produk penjual</h2>
                            <p class="text-[13px] text-[#5b6770]">{{ $stats['total_products'] ?? 0 }} produk, {{ $stats['available_products'] ?? 0 }} tersedia.</p>
                        </div>
                        <form action="{{ route('admin.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2">
                            <input type="hidden" name="bagian" value="produk">
                            <input type="search" name="product_q" value="{{ $productSearch ?? '' }}" placeholder="Cari nama produk / penjual..." aria-label="Cari produk" class="{{ $field }} sm:w-[230px]">
                            <select name="product_status" aria-label="Filter status produk" class="{{ $field }} cursor-pointer">
                                <option value="">Semua status</option>
                                <option value="tersedia" @selected(($productStatusFilter ?? '') === 'tersedia')>Tersedia</option>
                                <option value="terjual" @selected(($productStatusFilter ?? '') === 'terjual')>Terjual</option>
                                <option value="diarsipkan" @selected(($productStatusFilter ?? '') === 'diarsipkan')>Diarsipkan</option>
                            </select>
                            <button type="submit" class="{{ $btnDark }}">Cari</button>
                            @if (($productSearch ?? '') !== '' || ($productStatusFilter ?? '') !== '')
                                <a href="{{ $sectionUrl('produk') }}" class="{{ $btnSoft }} h-11">Reset</a>
                            @endif
                        </form>
                    </div>

                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[760px] border-collapse text-left">
                            <thead><tr>
                                <th class="{{ $th }}">Produk</th><th class="{{ $th }}">Penjual</th><th class="{{ $th }}">Harga / stok</th><th class="{{ $th }}">Status</th><th class="{{ $th }} text-right">Aksi</th>
                            </tr></thead>
                            <tbody class="text-[14px]">
                                @forelse ($products ?? [] as $product)
                                    <tr class="border-t border-[#edf3ef]">
                                        <td class="{{ $td }}">
                                            <p class="font-bold">{{ $product->product_name }}</p>
                                            <p class="text-[12px] text-[#5b6770]">{{ $product->category->category_name ?? 'Tanpa kategori' }} · {{ $product->condition ?? '-' }}</p>
                                        </td>
                                        <td class="{{ $td }}">
                                            <p class="font-semibold">{{ $product->seller->name ?? '-' }}</p>
                                            <p class="text-[12px] text-[#5b6770]">{{ $product->seller->campus ?? '-' }} · {{ $product->seller->email ?? '-' }}</p>
                                        </td>
                                        <td class="{{ $td }}">
                                            <p class="font-extrabold text-[#00523f]">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                                            <p class="text-[12px] text-[#5b6770]">Stok: {{ $product->stock }}</p>
                                        </td>
                                        <td class="{{ $td }}">
                                            @if (in_array($product->status, ['tersedia', 'available']))
                                                <span class="{{ $chip('green') }}">Tersedia</span>
                                            @elseif (in_array($product->status, ['terjual', 'sold']))
                                                <span class="{{ $chip('blue') }}">Terjual</span>
                                            @else
                                                <span class="{{ $chip('grey') }}">{{ $product->status === 'diarsipkan' ? 'Diarsipkan' : ucfirst($product->status) }}</span>
                                            @endif
                                        </td>
                                        <td class="{{ $td }} text-right">
                                            <div class="inline-flex items-center gap-2">
                                                <a href="{{ route('products.show', $product) }}" target="_blank" class="{{ $btnSoft }}">Lihat</a>
                                                <form action="{{ route('admin.products.destroy', $product) }}" method="POST" data-confirm="Yakin ingin menghapus produk {{ $product->product_name }} milik {{ $product->seller->name ?? 'penjual' }}?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="{{ $btnDanger }}">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-8 text-center text-[14px] text-[#5b6770]">Belum ada produk yang terdaftar.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if (isset($products) && method_exists($products, 'links'))
                        <div class="mt-4">{{ $products->links() }}</div>
                    @endif
                </section>
            @endif

            {{-- ===================== TRANSAKSI ===================== --}}
            @if ($bagian === 'transaksi')
                <section id="section-transaksi-cod" class="{{ $card }} mt-5" aria-labelledby="tx-title">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 id="tx-title" class="text-[17px] font-extrabold text-[#00382a]">Monitoring transaksi COD</h2>
                            <p class="text-[13px] text-[#5b6770]">{{ $stats['total_transactions'] }} transaksi.</p>
                        </div>
                        <form action="{{ route('admin.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2">
                            <input type="hidden" name="bagian" value="transaksi">
                            <input type="search" name="tx_q" value="{{ $transactionSearch ?? '' }}" placeholder="Cari produk, pembeli, penjual..." aria-label="Cari transaksi" class="{{ $field }} sm:w-[230px]">
                            <select name="tx_status" aria-label="Filter status transaksi" class="{{ $field }} cursor-pointer">
                                <option value="">Semua status</option>
                                <option value="menunggu" @selected(($transactionStatusFilter ?? '') === 'menunggu')>Menunggu Konfirmasi</option>
                                <option value="dijadwalkan" @selected(($transactionStatusFilter ?? '') === 'dijadwalkan')>Dijadwalkan COD</option>
                                <option value="selesai" @selected(($transactionStatusFilter ?? '') === 'selesai')>Selesai</option>
                                <option value="dibatalkan" @selected(($transactionStatusFilter ?? '') === 'dibatalkan')>Dibatalkan</option>
                            </select>
                            <button type="submit" class="{{ $btnDark }}">Cari</button>
                            @if (($transactionSearch ?? '') !== '' || ($transactionStatusFilter ?? '') !== '')
                                <a href="{{ $sectionUrl('transaksi') }}" class="{{ $btnSoft }} h-11">Reset</a>
                            @endif
                        </form>
                    </div>

                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[720px] border-collapse text-left">
                            <thead><tr>
                                <th class="{{ $th }}">Produk &amp; total</th><th class="{{ $th }}">Pembeli → penjual</th><th class="{{ $th }}">Titik COD &amp; jadwal</th><th class="{{ $th }}">Status</th>
                            </tr></thead>
                            <tbody class="text-[14px]">
                                @forelse ($transactions ?? [] as $tx)
                                    @php
                                        $firstItem = $tx->items->first();
                                        [$chipClass, $chipText] = $txChip($tx);
                                    @endphp
                                    <tr class="border-t border-[#edf3ef]">
                                        <td class="{{ $td }}">
                                            <p class="font-bold">{{ $firstItem?->product?->product_name ?? 'Produk tidak tersedia' }} <span class="text-[12px] font-medium text-[#5b6770]">×{{ $firstItem?->quantity ?? 1 }}</span></p>
                                            <p class="text-[13px] font-extrabold text-[#00523f]">Rp {{ number_format((float) ($tx->total_price ?? $tx->agreed_price ?? $firstItem?->subtotal ?? 0), 0, ',', '.') }}</p>
                                        </td>
                                        <td class="{{ $td }}">
                                            <p class="font-semibold">{{ $tx->buyer->name ?? '-' }} <span class="text-[#8a979e]">→</span> {{ $tx->seller->name ?? '-' }}</p>
                                            <p class="text-[12px] text-[#5b6770]">{{ $tx->buyer->campus ?? '-' }} / {{ $tx->seller->campus ?? '-' }}</p>
                                        </td>
                                        <td class="{{ $td }}">
                                            <p class="font-semibold">{{ $tx->meetingPoint->point_name ?? ($tx->custom_meeting_point ?? 'Belum ditentukan') }}</p>
                                            <p class="text-[12px] text-[#5b6770]">{{ $tx->cod_schedule ? \Carbon\Carbon::parse($tx->cod_schedule)->format('d M Y, H:i') : ($tx->created_at?->format('d M Y, H:i') ?? '-') }}</p>
                                        </td>
                                        <td class="{{ $td }}">
                                            <span class="{{ $chipClass }}">{{ $chipText }}</span>
                                            @if ($tx->cancel_reason)
                                                <p class="mt-1 max-w-[220px] text-[12px] break-words text-[#5b6770]">{{ $tx->cancelled_by_label }}: {{ $tx->cancel_reason }}</p>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="py-8 text-center text-[14px] text-[#5b6770]">Belum ada transaksi COD yang tercatat.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if (isset($transactions) && method_exists($transactions, 'links'))
                        <div class="mt-4">{{ $transactions->links() }}</div>
                    @endif
                </section>
            @endif

            {{-- ===================== PENGGUNA ===================== --}}
            @if ($bagian === 'pengguna')
                <section class="{{ $card }} mt-5" aria-labelledby="users-title">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <h2 id="users-title" class="text-[17px] font-extrabold text-[#00382a]">Akun &amp; role pengguna</h2>
                        <form action="{{ route('admin.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2">
                            <input type="hidden" name="bagian" value="pengguna">
                            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau NPM..." aria-label="Cari pengguna" class="{{ $field }} sm:w-[230px]">
                            <select name="role" aria-label="Filter role" class="{{ $field }} cursor-pointer">
                                <option value="">Semua role</option>
                                <option value="user" @selected($roleFilter === 'user')>User</option>
                                <option value="admin" @selected($roleFilter === 'admin')>Admin</option>
                            </select>
                            <button type="submit" class="{{ $btnDark }}">Cari</button>
                            @if ($search !== '' || $roleFilter !== '')
                                <a href="{{ $sectionUrl('pengguna') }}" class="{{ $btnSoft }} h-11">Reset</a>
                            @endif
                        </form>
                    </div>

                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[760px] border-collapse text-left">
                            <thead><tr>
                                <th class="{{ $th }}">Pengguna</th><th class="{{ $th }}">Kampus / NPM</th><th class="{{ $th }}">Role</th><th class="{{ $th }}">Status akun</th><th class="{{ $th }} text-right">Aksi</th>
                            </tr></thead>
                            <tbody class="text-[14px]">
                                @forelse ($users as $user)
                                    <tr class="border-t border-[#edf3ef]">
                                        <td class="{{ $td }}">
                                            <p class="font-bold">{{ $user->name }}</p>
                                            <p class="text-[12px] text-[#5b6770]">{{ $user->email }}</p>
                                        </td>
                                        <td class="{{ $td }} text-[13px] text-[#3f5249]">{{ $user->campus ?? '-' }} · {{ $user->npm ?? '-' }}</td>
                                        <td class="{{ $td }}">
                                            <form action="{{ route('admin.users.role', $user) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <select name="role" data-auto-submit aria-label="Role {{ $user->name }}" @disabled($user->user_id === auth()->id()) class="h-10 cursor-pointer rounded-full border-2 border-transparent bg-[#e4eee9] px-3.5 text-[13px] font-bold text-[#1f2933] outline-none focus:border-[#00523f] disabled:cursor-not-allowed disabled:text-[#8a979e]">
                                                    <option value="user" @selected($user->role === 'user')>user</option>
                                                    <option value="admin" @selected($user->role === 'admin')>admin</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td class="{{ $td }}"><span class="{{ $user->is_active ? $chip('green') : $chip('red') }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        <td class="{{ $td }} text-right">
                                            @if ($user->user_id === auth()->id())
                                                <span class="text-[13px] text-[#5b6770]">Akun saat ini</span>
                                            @else
                                                <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    @if ($user->is_active)
                                                        <button type="submit" class="{{ $btnDanger }}">Nonaktifkan</button>
                                                    @else
                                                        <button type="submit" class="{{ $btnSoft }}">Aktifkan</button>
                                                    @endif
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-8 text-center text-[14px] text-[#5b6770]">Pengguna tidak ditemukan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">{{ $users->links() }}</div>
                </section>
            @endif

            {{-- ===================== LAPORAN ===================== --}}
            @if ($bagian === 'laporan')
                <section class="mt-5" aria-labelledby="reports-title">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex gap-1.5 rounded-full bg-[#e4eee9] p-1" role="tablist" aria-label="Jenis laporan">
                            @foreach (['barang' => ['Barang', $stats['pending_product_reports']], 'pengguna' => ['Pengguna', $stats['pending_user_reports']]] as $kindKey => [$kindLabel, $kindCount])
                                <a href="{{ route('admin.dashboard', ['bagian' => 'laporan', 'jenis' => $kindKey, 'laporan' => $reportStatus]) }}" @if ($reportKind === $kindKey) aria-current="page" @endif
                                   class="flex items-center gap-1.5 rounded-full px-4 py-2 text-[14px] font-bold transition {{ $reportKind === $kindKey ? 'bg-[#00523f] text-white' : 'text-[#1f2933] hover:bg-white/60' }}">
                                    {{ $kindLabel }}
                                    @if ($kindCount > 0)
                                        <span class="rounded-full bg-[#fdecec] px-1.5 text-[11px] leading-5 font-extrabold text-[#9b3434]">{{ $kindCount }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                        <div class="flex gap-1.5 rounded-full bg-[#e4eee9] p-1">
                            @foreach (['baru' => 'Baru', 'selesai' => 'Selesai'] as $statusKey => $statusLabel)
                                <a href="{{ route('admin.dashboard', ['bagian' => 'laporan', 'jenis' => $reportKind, 'laporan' => $statusKey]) }}" @if ($reportStatus === $statusKey) aria-current="page" @endif
                                   class="rounded-full px-4 py-2 text-[13px] font-bold transition {{ $reportStatus === $statusKey ? 'bg-white text-[#00523f] shadow-[0_1px_3px_rgba(0,0,0,0.08)]' : 'text-[#1f2933] hover:bg-white/60' }}">{{ $statusLabel }}</a>
                            @endforeach
                        </div>
                    </div>
                    <h2 id="reports-title" class="sr-only">Laporan {{ $reportKind }}</h2>
                    <p class="mt-2 text-[13px] text-[#5b6770]">{{ $reportKind === 'barang' ? 'Barang' : 'Pengguna' }} dengan laporan terbanyak ada di paling atas.</p>

                    @if ($reportKind === 'barang')
                    <div class="mt-4 space-y-3">
                        @forelse ($reportGroups as $reports)
                            @php
                                $reportedProduct = $reports->first()->product;
                                $topReason = $reports->countBy('reason')->sortDesc()->keys()->first();
                                $reportCover = $reportedProduct?->media->first();
                            @endphp
                            <details class="group rounded-[22px] border bg-white {{ $reportStatus === 'baru' ? 'border-[#f0c9c9]' : 'border-[#e1ece6]' }}">
                                <summary class="flex cursor-pointer list-none flex-wrap items-center gap-3 p-3.5 sm:flex-nowrap">
                                    <div class="size-12 shrink-0 overflow-hidden rounded-[12px] bg-[#dcefe6]">
                                        @if ($reportCover)
                                            <img src="{{ $reportCover->small_url }}" alt="" class="size-full object-cover">
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[15px] font-bold">{{ $reportedProduct?->product_name ?? 'Barang sudah dihapus' }}</p>
                                        <p class="text-[12px] text-[#5b6770]">{{ $reports->count() }} laporan · terbanyak: {{ config('seklov.report_reasons.'.$topReason.'.0', $topReason) }} · penjual {{ $reportedProduct?->seller?->name ?? '-' }}</p>
                                    </div>
                                    <span class="{{ $reportStatus === 'baru' ? $chip('red') : $chip('green') }}">{{ $reportStatus === 'baru' ? 'Baru' : 'Selesai' }}</span>
                                    <span class="{{ $btnSoft }} group-open:bg-[#00523f] group-open:text-white">Detail</span>
                                </summary>
                                <div class="border-t border-[#edf3ef] px-3.5 pt-3 pb-3.5">
                                    <ul class="space-y-2">
                                        @foreach ($reports as $report)
                                            <li class="rounded-[14px] bg-[#f3f8f5] px-3.5 py-2.5 text-[13px]">
                                                <p><strong>{{ $report->reporter?->name ?? 'Pengguna' }}</strong> · {{ $report->reasonLabel() }} · <span class="text-[#5b6770]">{{ $report->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}</span></p>
                                                @if ($report->note)
                                                    <p class="mt-1 text-[#3f5249]">“{{ $report->note }}”</p>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if ($reportedProduct)
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <a href="{{ route('products.show', $reportedProduct) }}" target="_blank" class="{{ $btnSoft }}">Lihat barang</a>
                                            @if ($reportStatus === 'baru')
                                                <form method="POST" action="{{ route('admin.reports.resolve', $reportedProduct) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="{{ $btnSoft }}">Tandai selesai</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.products.destroy', $reportedProduct) }}" data-confirm="Hapus barang {{ $reportedProduct->product_name }}?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="{{ $btnDanger }}">Hapus barang</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </details>
                        @empty
                            <p class="rounded-[22px] border-2 border-dashed border-[#cfe0d7] bg-white px-4 py-10 text-center text-[14px] text-[#5b6770]">{{ $reportStatus === 'baru' ? 'Tidak ada laporan baru.' : 'Belum ada laporan yang diselesaikan.' }}</p>
                        @endforelse
                    </div>
                    @else
                    <div class="mt-4 space-y-3">
                        @forelse ($userReportGroups as $reports)
                            @php
                                $reportedUser = $reports->first()->reported;
                                $topReason = $reports->countBy('reason')->sortDesc()->keys()->first();
                            @endphp
                            <details class="group rounded-[22px] border bg-white {{ $reportStatus === 'baru' ? 'border-[#f0c9c9]' : 'border-[#e1ece6]' }}">
                                <summary class="flex cursor-pointer list-none flex-wrap items-center gap-3 p-3.5 sm:flex-nowrap">
                                    <x-avatar :user="$reportedUser" size="size-12" text="text-[18px]" />
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[15px] font-bold">{{ $reportedUser?->name ?? 'Pengguna dihapus' }}
                                            @if ($reportedUser && ! $reportedUser->is_active)<span class="{{ $chip('grey') }} ml-1">Nonaktif</span>@endif
                                        </p>
                                        <p class="text-[12px] text-[#5b6770]">{{ $reports->count() }} laporan · terbanyak: {{ config('seklov.user_report_reasons.'.$topReason.'.0', $topReason) }} · {{ $reportedUser?->email }}</p>
                                    </div>
                                    <span class="{{ $reportStatus === 'baru' ? $chip('red') : $chip('green') }}">{{ $reportStatus === 'baru' ? 'Baru' : 'Selesai' }}</span>
                                    <span class="{{ $btnSoft }} group-open:bg-[#00523f] group-open:text-white">Detail</span>
                                </summary>
                                <div class="border-t border-[#edf3ef] px-3.5 pt-3 pb-3.5">
                                    <ul class="space-y-2">
                                        @foreach ($reports as $report)
                                            @php
                                                $conversation = $report->conversation_id ? $reportConversations->get($report->conversation_id) : null;
                                            @endphp
                                            <li class="rounded-[14px] bg-[#f3f8f5] px-3.5 py-2.5 text-[13px]">
                                                <p><strong>{{ $report->reporter?->name ?? 'Pengguna' }}</strong> · {{ $report->reasonLabel() }} · <span class="text-[#5b6770]">{{ $report->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}</span></p>
                                                @if ($report->note)
                                                    <p class="mt-1 text-[#3f5249]">“{{ $report->note }}”</p>
                                                @endif
                                                @if ($conversation)
                                                    <details class="mt-2">
                                                        <summary class="cursor-pointer text-[12px] font-bold text-[#00523f]">Lihat 10 pesan terakhir dari chat</summary>
                                                        <ol class="mt-2 space-y-1.5 border-l-2 border-[#cfe0d7] pl-3">
                                                            @foreach ($conversation->messages->take(10)->reverse() as $message)
                                                                <li class="text-[12px]"><strong>{{ (int) $message->sender_id === (int) $conversation->buyer_id ? $conversation->buyer?->name : $conversation->seller?->name }}:</strong> {{ $message->message_text }} <span class="text-[#8a979e]">{{ $message->sent_at?->format('d/m H.i') }}</span></li>
                                                            @endforeach
                                                        </ol>
                                                    </details>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if ($reportedUser)
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <a href="{{ route('store.show', $reportedUser) }}" target="_blank" class="{{ $btnSoft }}">Lihat profil</a>
                                            @if ($reportStatus === 'baru')
                                                <form method="POST" action="{{ route('admin.user-reports.resolve', $reportedUser) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="{{ $btnSoft }}">Tandai selesai</button>
                                                </form>
                                            @endif
                                            @if ($reportedUser->is_active && ! $reportedUser->isAdmin())
                                                <form method="POST" action="{{ route('admin.users.toggle-status', $reportedUser) }}" data-confirm="Nonaktifkan akun {{ $reportedUser->name }}?">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="{{ $btnDanger }}">Nonaktifkan akun</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </details>
                        @empty
                            <p class="rounded-[22px] border-2 border-dashed border-[#cfe0d7] bg-white px-4 py-10 text-center text-[14px] text-[#5b6770]">{{ $reportStatus === 'baru' ? 'Tidak ada laporan pengguna baru.' : 'Belum ada laporan pengguna yang diselesaikan.' }}</p>
                        @endforelse
                    </div>
                    @endif
                </section>
            @endif
        </div>
    </main>

    {{-- Modal Edit Titik COD --}}
    <div id="editPointModal" style="display: none;" class="fixed inset-0 z-50 items-end justify-center overflow-y-auto bg-[#002f23]/45 sm:items-center sm:p-4">
        <div role="dialog" aria-modal="true" aria-labelledby="edit-point-title" class="max-h-[calc(100vh-2rem)] w-full max-w-md overflow-y-auto overscroll-contain rounded-t-[28px] bg-white p-5 shadow-[0_30px_70px_rgba(0,47,35,0.35)] sm:rounded-[28px] sm:p-6">
            <div class="flex items-center justify-between">
                <h3 id="edit-point-title" class="text-[19px] font-extrabold text-[#00382a]">Edit titik COD</h3>
                <button type="button" data-edit-point-close aria-label="Tutup" class="flex size-10 cursor-pointer items-center justify-center rounded-full bg-[#e4eee9] text-[20px] leading-none text-[#00523f]">&times;</button>
            </div>
            <form id="editPointForm" method="POST" class="mt-4 space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label for="editPointCampus" class="{{ $label }}">Kampus</label>
                    <select id="editPointCampus" name="campus" required class="{{ $fieldSoft }} cursor-pointer">
                        <option value="UNSIKA">UNSIKA</option>
                        <option value="UBP">UBP</option>
                    </select>
                </div>
                <div>
                    <label for="editPointName" class="{{ $label }}">Nama titik COD</label>
                    <input type="text" id="editPointName" name="point_name" required class="{{ $fieldSoft }}">
                </div>
                <div>
                    <label for="editPointDescription" class="{{ $label }}">Deskripsi / patokan lokasi</label>
                    <textarea id="editPointDescription" name="address_description" rows="3" required class="w-full rounded-[20px] border-2 border-transparent bg-[#e4eee9] px-4 py-3 text-[14px] outline-none focus:border-[#00523f] focus:bg-white"></textarea>
                </div>
                <label class="inline-flex cursor-pointer items-center gap-2 text-[14px] font-semibold">
                    <input type="checkbox" id="editPointActive" name="is_active" value="1" class="size-4 rounded accent-[#00523f]">
                    Titik COD aktif
                </label>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" data-edit-point-close class="{{ $btnSoft }} h-11 px-5">Batal</button>
                    <button type="submit" class="{{ $btnDark }}">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script nonce="{{ Vite::cspNonce() }}">
        function filterMeetingPoints() {
            const keyword = (document.getElementById('pointSearchInput')?.value || '').trim().toLowerCase();
            const campus = (document.getElementById('campusFilterSelect')?.value || '').trim().toLowerCase();
            const rows = document.querySelectorAll('.meeting-point-row');
            const emptyFilterRow = document.getElementById('emptyFilterRow');
            let visibleCount = 0;

            rows.forEach((row) => {
                const rowCampus = (row.dataset.campus || '').toLowerCase();
                const rowSearch = (row.dataset.search || '').toLowerCase();

                const matchCampus = campus === '' || rowCampus === campus;
                const matchKeyword = keyword === '' || rowSearch.includes(keyword);

                if (matchCampus && matchKeyword) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            if (emptyFilterRow) {
                emptyFilterRow.style.display = (rows.length > 0 && visibleCount === 0) ? '' : 'none';
            }
        }

        function openEditPointModal(button) {
            const modal = document.getElementById('editPointModal');
            const form = document.getElementById('editPointForm');

            form.action = `/admin/meeting-points/${button.dataset.id}`;
            document.getElementById('editPointCampus').value = button.dataset.campus;
            document.getElementById('editPointName').value = button.dataset.name;
            document.getElementById('editPointDescription').value = button.dataset.description;
            document.getElementById('editPointActive').checked = button.dataset.active === '1';

            modal.style.display = 'flex';
        }

        function closeEditPointModal() {
            document.getElementById('editPointModal').style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.getElementById('pointSearchInput');
            const campusSelect = document.getElementById('campusFilterSelect');

            if (searchInput) searchInput.addEventListener('input', filterMeetingPoints);
            if (campusSelect) campusSelect.addEventListener('change', filterMeetingPoints);

            document.querySelectorAll('[data-edit-point]').forEach((button) => button.addEventListener('click', () => openEditPointModal(button)));
            document.querySelectorAll('[data-edit-point-close]').forEach((button) => button.addEventListener('click', closeEditPointModal));

            filterMeetingPoints();

            // HP: geser menu supaya bagian yang aktif terlihat.
            document.querySelector('nav[aria-label="Menu admin"] [aria-current="page"]')?.scrollIntoView({ block: 'nearest', inline: 'center' });
        });
    </script>
</body>
</html>
