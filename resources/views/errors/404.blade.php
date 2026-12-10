@extends('errors.layout')
@section('title', 'Tidak ditemukan')
@section('code', '404')
@section('heading', 'Halaman tidak ditemukan')
@section('message', 'Halaman yang kamu cari tidak ada, sudah dihapus, atau barangnya sudah diarsipkan. Coba cari barang lain di Beranda.')
@section('extra')<a href="{{ url('/bantuan') }}" class="inline-flex h-12 items-center rounded-full px-5 text-[15px] font-bold text-[#00523f] underline">Pusat bantuan</a>@endsection
