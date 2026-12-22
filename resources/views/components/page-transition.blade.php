{{--
    Fade singkat saat pindah halaman (lamanya diatur di resources/css/animations.css).
    Harus inline: kalau ditaruh di file CSS, aturannya kadang belum terbaca saat halaman baru
    tampil dan fade-nya dilewati.
--}}
<style>@media (prefers-reduced-motion: no-preference) { @view-transition { navigation: auto; } }</style>
