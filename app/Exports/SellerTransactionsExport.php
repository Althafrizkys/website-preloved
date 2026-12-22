<?php

namespace App\Exports;

use App\Models\Transaction;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class SellerTransactionsExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping
{
    public function __construct(
        protected int $sellerId,
        protected ?CarbonInterface $start = null,
        protected ?CarbonInterface $end = null,
    ) {}

    /** Teks selalu disimpan sebagai teks, supaya nama seperti "=HYPERLINK(...)" tidak dijalankan sebagai rumus. */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function collection(): Collection
    {
        return Transaction::query()
            ->where('seller_id', $this->sellerId)
            ->with([
                'buyer:user_id,name,campus',
                'meetingPoint',
                'items.product',
            ])
            ->createdBetween($this->start, $this->end)
            ->orderByDesc('created_at')
            ->orderByDesc('transaction_id')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'No. Pesanan',
            'Tanggal Transaksi',
            'Nama Barang',
            'Jumlah',
            'Pembeli',
            'Kampus Pembeli',
            'Lokasi COD',
            'Metode Pembayaran',
            'Total Harga',
            'Status',
            'Tanggal Selesai',
        ];
    }

    /**
     * @param  Transaction  $transaction
     * @return list<int|float|string>
     */
    public function map($transaction): array
    {
        $productNames = $transaction->items
            ->map(fn ($item) => $item->item_name_snapshot ?? $item->product?->product_name ?? 'Barang')
            ->filter()
            ->implode(', ');

        $meetingPoint = $transaction->meetingPoint
            ? trim(($transaction->meetingPoint->campus ?? '').' - '.($transaction->meetingPoint->point_name ?? ''), ' -')
            : '-';

        return [
            '#'.$transaction->transaction_id,
            $transaction->created_at?->format('d-m-Y H:i') ?? '-',
            $productNames !== '' ? $productNames : '-',
            (int) $transaction->items->sum('quantity'),
            $transaction->buyer?->name ?? '-',
            $transaction->buyer?->campus ?? '-',
            $meetingPoint !== '' ? $meetingPoint : '-',
            strtoupper((string) ($transaction->payment_method ?? 'cod')),
            (float) $transaction->total_price,
            $transaction->status_label,
            $transaction->completed_at?->format('d-m-Y H:i') ?? '-',
        ];
    }
}
