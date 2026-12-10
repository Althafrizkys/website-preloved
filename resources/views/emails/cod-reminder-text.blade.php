Halo {{ $recipient->name }},

Ini pengingat jadwal COD {{ $day }} untuk pesanan #{{ $transaction->transaction_id }}.

Barang  : {{ $itemLabel }}
Waktu   : {{ $date }}, pukul {{ $time }}
Tempat  : {{ $place }}
Bertemu : {{ $other?->name ?? 'pengguna Seklov' }}

{{ $tip }}
Tidak bisa datang? Kabari lewat chat Seklov supaya jadwal bisa diubah.

Lihat pesanan: {{ $url }}

Seklov - marketplace preloved mahasiswa UNSIKA & UBP
