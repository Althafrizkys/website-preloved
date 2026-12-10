{{-- Email pengingat COD H-1, gaya tiket (opsi B). Gaya inline supaya rapi di Gmail. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengingat COD</title>
</head>
<body style="margin:0;padding:0;background:#f3f8f5;font-family:'Plus Jakarta Sans',Segoe UI,Arial,sans-serif;color:#1f2933;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f8f5;">
    <tr>
        <td align="center" style="padding:28px 14px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;">
                <tr>
                    <td style="padding:0 4px 14px;font-size:18px;font-weight:800;color:#00523f;">Seklov</td>
                </tr>
                <tr>
                    <td style="padding:0 4px 12px;font-size:15px;line-height:1.5;">
                        Halo {{ $recipient->name }}, ini pengingat jadwal COD <b>{{ $day }}</b>.
                    </td>
                </tr>
                <tr>
                    <td>
                        {{-- Tiket COD --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ffffff;border:1.5px dashed #9cc4b3;border-radius:18px;">
                            <tr>
                                <td width="112" align="center" style="background:#dcefe6;border-radius:16px 0 0 16px;padding:18px 8px;color:#00382a;">
                                    <div style="font-size:11px;font-weight:800;letter-spacing:.04em;">{{ strtoupper($day) }}</div>
                                    <div style="font-size:28px;font-weight:800;line-height:1.2;">{{ $time }}</div>
                                </td>
                                <td style="padding:16px 18px;font-size:14px;line-height:1.55;">
                                    <div style="font-weight:800;font-size:15px;">Tiket COD #{{ $transaction->transaction_id }}</div>
                                    <div style="color:#3f5249;">{{ $itemLabel }}</div>
                                    <div style="color:#5b6770;">{{ $date }}</div>
                                    <div style="color:#5b6770;">{{ $place }} · dengan {{ $other?->name ?? 'pengguna Seklov' }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:14px 4px 0;font-size:14px;line-height:1.55;color:#3f5249;">
                        {{ $tip }}<br>
                        Tidak bisa datang? Kabari lewat chat Seklov supaya jadwal bisa diubah.
                    </td>
                </tr>
                <tr>
                    <td style="padding:18px 4px 0;">
                        <a href="{{ $url }}" style="display:inline-block;padding:12px 24px;border-radius:999px;background:#00523f;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;">Lihat pesanan</a>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 4px 0;font-size:12px;color:#6b7a82;">
                        Seklov · marketplace preloved mahasiswa UNSIKA &amp; UBP
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
