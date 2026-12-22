<p>Seklov hanya untuk mahasiswa UNSIKA dan UBP. Daftar dengan email kampus, lalu verifikasi kode OTP yang dikirim ke email.</p>

<h2 class="mt-7 text-[19px] font-extrabold text-[#00382a]">Menjual barang</h2>
@include('help._steps', ['steps' => [
    ['Pasang barang', 'Tekan <strong>+ Jual barang</strong>, unggah minimal 1 foto asli, lalu isi nama, harga, stok, kategori, kondisi, dan deskripsi. Sebutkan kekurangan barang dengan jujur.'],
    ['Tanggapi tawaran dan chat', 'Kalau barang bisa dinego, tawaran pembeli masuk ke notifikasi dan halaman edit barang. Kamu bisa menerima atau menolaknya.'],
    ['Konfirmasi pesanan', 'Pesanan baru muncul di <strong>Daftar transaksi → Penjualan</strong>. Konfirmasi, lalu sepakati waktu COD lewat chat.'],
    ['COD dan selesaikan', 'Bertemu di titik COD yang dipilih, terima pembayaran tunai, lalu tandai transaksi selesai.'],
]])

<h2 class="mt-7 text-[19px] font-extrabold text-[#00382a]">Membeli barang</h2>
@include('help._steps', ['steps' => [
    ['Cari barang', 'Gunakan pencarian dan filter kategori, kondisi, nego, dan harga di Beranda.'],
    ['Nego atau langsung beli', 'Tekan <strong>Nego</strong> untuk menawar, <strong>Beli Sekarang</strong> untuk satu barang, atau <strong>Keranjang</strong> untuk beberapa barang dari penjual yang sama.'],
    ['Pilih titik COD', 'Saat checkout, pilih kampus dan titik COD resmi. Pembayaran selalu COD (bayar di tempat).'],
    ['Ketemu, cek, bayar', 'Cek barang sesuai foto dan keterangan sebelum membayar, lalu beri rating penjual setelah transaksi selesai.'],
]])

<h2 class="mt-7 text-[19px] font-extrabold text-[#00382a]">Tidak menemukan barangnya?</h2>
<p class="mt-2">Tulis di <a href="{{ route('wishlist.index') }}" class="font-bold text-[#00523f] underline">Permintaan barang</a>. Mahasiswa yang punya barangnya bisa langsung menawarkan lewat chat.</p>

@if (config('seklov.boost.enabled'))
<h2 class="mt-7 text-[19px] font-extrabold text-[#00382a]">Boost barang</h2>
<p class="mt-2">Pemilik barang bisa memakai <strong>Boost</strong> (3, 5, atau 7 hari) agar barangnya tampil paling atas di Beranda dengan label Boost. Saat ini pembayaran boost masih dalam mode uji coba, jadi boost aktif tanpa biaya.</p>
@endif
