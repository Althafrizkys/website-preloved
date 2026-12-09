{{--
    Link ke halaman profil toko seorang user.
    - :user   user tujuan; kalau kosong, isi slot tampil sebagai teks biasa.
    - plain   tanpa gaya teks (dipakai untuk membungkus avatar).
    Contoh: <x-profile-link :user="$seller">{{ $seller->name }}</x-profile-link>
--}}
@props(['user' => null, 'plain' => false])

@php
    $style = $plain
        ? 'rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b8f6c]'
        : 'font-semibold text-[#00523f] underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b8f6c]';
@endphp

@if ($user)
    <a href="{{ route('store.show', $user) }}" title="Lihat profil {{ $user->name }}" {{ $attributes->merge(['class' => $style]) }}>{{ $slot }}</a>
@else
    <span {{ $attributes }}>{{ $slot }}</span>
@endif
