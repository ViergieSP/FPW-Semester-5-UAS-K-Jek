<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class OrdersExport implements FromQuery, ShouldAutoSize, WithEvents, WithHeadings
{
    protected $query;

    public function __construct($query)
    {
        $this->query = $query;
    }

    /**
     * @return Builder|Order
     */
    public function query(): Builder
    {
        return $this->query;
    }

    /**
     * @return array<string>
     */
    public function headings(): array
    {
        return [
            'Kode Pesanan',
            'Pelanggan',
            'Driver',
            'Titik Jemput',
            'Titik Tujuan',
            'Jarak (km)',
            'Total Tarif (Rp)',
            'Status',
            'Dibuat pada',
            'Selesai pada',
        ];
    }

    /**
     * @param  mixed  $row
     * @return array<string>
     */
    public function map($row): array
    {
        return [
            $row->order_code,
            $row->customer?->name ?? '-',
            $row->driver?->name ?? '-',
            $row->pickup_address,
            $row->destination_address,
            number_format((float) $row->distance_km, 2, ',', '.'),
            number_format((float) $row->total_fare, 0, ',', '.'),
            ucfirst(str_replace('_', ' ', $row->status)),
            $row->created_at ? $row->created_at->format('d M Y, H:i') : '-',
            $row->completed_at ? $row->completed_at->format('d M Y, H:i') : '-',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();

                // Currency column (G) - treat as number
                $sheet->getStyle("G2:G{$highestRow}")->getNumberFormat()
                    ->setFormatCode('#,##0');

                // Distance column (F) - number with 2 decimals
                $sheet->getStyle("F2:F{$highestRow}")->getNumberFormat()
                    ->setFormatCode('#,##0.00');

                // Date columns (I and J)
                $sheet->getStyle("I2:J{$highestRow}")->getNumberFormat()
                    ->setFormatCode('dd mmm yyyy, hh:mm');

                // Header styling
                $headerRange = "A1:{$highestColumn}1";
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getFill()->setFillType(
                    Fill::FILL_SOLID
                )->getStartColor()->setARGB('FFF3F4F6');
            },
        ];
    }
}
