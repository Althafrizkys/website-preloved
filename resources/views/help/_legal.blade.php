{{-- Dokumen pasal. $updated = tanggal, $sections = [[judul, [paragraf...]], ...] --}}
<p class="text-[13px] font-semibold text-[#5b6770]">Terakhir diperbarui {{ $updated }}</p>
@foreach ($sections as $i => [$heading, $paragraphs])
    <h2 class="mt-6 text-[17px] font-extrabold text-[#00382a]">{{ $i + 1 }}. {{ $heading }}</h2>
    @foreach ($paragraphs as $paragraph)
        <p class="mt-2">{{ $paragraph }}</p>
    @endforeach
@endforeach
<p class="mt-7 rounded-[18px] bg-[#f3f8f5] px-4 py-3.5 text-[14px]">Pertanyaan tentang dokumen ini dapat dikirim ke <a href="mailto:seklov.app@gmail.com" class="font-bold text-[#00523f] underline">seklov.app@gmail.com</a>.</p>
