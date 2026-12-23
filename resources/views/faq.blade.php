<x-layouts.app
    title="FAQ"
    description="Pertanyaan umum tentang jual beli, nego, COD, titik temu, dan keamanan transaksi di Seklov."
>
    <div class="mx-auto max-w-[1184px]">
        <header class="rounded-[28px] bg-[#00523f] px-6 py-8 text-white sm:px-10 sm:py-10">
            <h1 class="text-[32px] font-extrabold tracking-[-0.02em] sm:text-[40px]">FAQ Seklov</h1>
            <p class="mt-2 max-w-[680px] text-[15px] leading-relaxed text-white/82 sm:text-[16px]">
                Jawaban ringkas berdasarkan fitur yang tersedia di Seklov.
            </p>
        </header>

        <div class="mt-7 grid gap-3">
            <section class="rounded-[22px] border border-[#e1ece6] bg-white p-5 sm:p-6">
                <h2 class="text-[18px] font-extrabold text-[#00382a]">Apa itu Seklov?</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-[#3f5249]">Seklov adalah marketplace barang preloved untuk mahasiswa UNSIKA dan UBP Karawang. Pengguna dapat menjual atau mencari barang bekas maupun baru melalui pencarian dan filter aplikasi.</p>
            </section>

            <section class="rounded-[22px] border border-[#e1ece6] bg-white p-5 sm:p-6">
                <h2 class="text-[18px] font-extrabold text-[#00382a]">Bagaimana cara kerja COD?</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-[#3f5249]">Pembeli memilih barang, mengatur jumlah bila diperlukan, lalu membuat transaksi atau menawar lewat aplikasi. Jadwal dan titik temu dipilih dari titik COD yang dikelola admin, kemudian kedua pihak bertemu untuk memeriksa dan menyelesaikan pembayaran tunai.</p>
            </section>

            <section class="rounded-[22px] border border-[#e1ece6] bg-white p-5 sm:p-6">
                <h2 class="text-[18px] font-extrabold text-[#00382a]">Di mana titik temu COD?</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-[#3f5249]">Titik temu dipilih dari daftar titik COD kampus yang dikelola admin Seklov. Buka <a href="{{ route('help.show', 'titik-cod') }}" class="font-bold text-[#00523f] underline">halaman titik COD</a> untuk melihat titik yang sedang tersedia.</p>
            </section>

            <section class="rounded-[22px] border border-[#e1ece6] bg-white p-5 sm:p-6">
                <h2 class="text-[18px] font-extrabold text-[#00382a]">Apakah negosiasi tersedia untuk semua barang?</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-[#3f5249]">Tidak. Penjual menentukan apakah suatu barang dapat dinegosiasikan saat membuat atau mengubah barang.</p>
            </section>

            <section class="rounded-[22px] border border-[#e1ece6] bg-white p-5 sm:p-6">
                <h2 class="text-[18px] font-extrabold text-[#00382a]">Bagaimana menjaga keamanan transaksi?</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-[#3f5249]">Gunakan titik COD resmi, cek barang sebelum membayar, hindari transfer sebelum menerima barang, dan selesaikan transaksi melalui aplikasi. Pengguna dapat melaporkan barang atau pengguna lewat fitur yang tersedia.</p>
            </section>

            <section class="rounded-[22px] border border-[#e1ece6] bg-white p-5 sm:p-6">
                <h2 class="text-[18px] font-extrabold text-[#00382a]">Informasi tambahan yang belum tersedia</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-[#3f5249]">TODO: Pemilik perlu melengkapi kebijakan pengembalian, batas waktu pembayaran, penanganan sengketa, jadwal dukungan, dan akun media sosial resmi.</p>
            </section>
        </div>
    </div>
</x-layouts.app>
