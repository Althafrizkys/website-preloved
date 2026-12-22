@include('help._legal', ['updated' => config('seklov.boost.enabled') ? '10 Desember 2026' : '23 Desember 2026', 'sections' => [
    ['Tentang Seklov', [
        'Seklov (Student Exclusive Karawang Preloved) adalah tempat jual-beli barang antar mahasiswa UNSIKA dan UBP. Seklov mempertemukan penjual dan pembeli, tetapi bukan pihak dalam jual-beli dan tidak menyimpan uang transaksi.',
    ]],
    ['Akun', [
        'Akun hanya untuk mahasiswa aktif UNSIKA dan UBP yang mendaftar dengan email kampus dan menyelesaikan verifikasi OTP.',
        'Kamu bertanggung jawab menjaga kerahasiaan password dan atas semua aktivitas di akunmu. Satu orang sebaiknya memakai satu akun.',
        'Admin dapat menonaktifkan akun yang melanggar ketentuan ini.',
    ]],
    ['Barang yang dijual', [
        'Barang harus milik sendiri, legal, dan sesuai foto serta keterangan. Kekurangan barang wajib ditulis dengan jujur.',
        'Dilarang menjual barang ilegal atau berbahaya, obat-obatan, senjata, barang palsu, barang hasil curian, akun digital, dan jasa joki tugas atau ujian.',
        'Admin dapat menghapus barang yang melanggar tanpa pemberitahuan sebelumnya.',
    ]],
    ['Transaksi dan COD', [
        'Semua transaksi dibayar tunai saat bertemu (COD) di titik COD yang dipilih. Pembeli sebaiknya memeriksa barang sebelum membayar.',
        'Harga yang disepakati lewat nego berlaku untuk transaksi tersebut. Pesanan dapat dibatalkan oleh pembeli atau penjual selama belum ditandai selesai, dan sebaiknya dikabarkan lewat chat sebelum jadwal COD.',
        'Seklov tidak menjamin kualitas barang dan tidak bertanggung jawab atas kerugian dari transaksi antar pengguna, namun akan menindak akun yang terbukti menipu.',
    ]],
    ...(config('seklov.boost.enabled') ? [['Boost', [
        'Boost menampilkan barang di urutan teratas Beranda selama 3, 5, atau 7 hari. Boost tidak menjamin barang terjual.',
        'Saat pembayaran boost masih dalam mode uji coba, boost diberikan tanpa biaya dan ketentuan harga dapat berubah.',
    ]]] : []),
    ['Perilaku pengguna', [
        'Gunakan chat dengan sopan. Dilarang menyebarkan spam, ujaran kebencian, pelecehan, atau meminta pembayaran di luar COD.',
        'Kamu dapat memblokir atau melaporkan pengguna lain dari halaman chat. Admin dapat menonaktifkan akun yang terbukti melanggar.',
    ]],
    ['Perubahan ketentuan', [
        'Ketentuan ini dapat diperbarui sewaktu-waktu. Tanggal pembaruan tercantum di bagian atas halaman ini.',
    ]],
]])
