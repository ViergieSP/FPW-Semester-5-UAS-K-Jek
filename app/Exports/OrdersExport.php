<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class OrdersExport implements FromQuery, ShouldAutoSize, WithEvents, WithHeadings, WithMapping
{
    protected Builder $query;

    public function __construct(Builder $query)
    {
        $this->query = $query;
    }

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
     * @param  Order  $row
     * @return array<int, mixed>
     */
    public function map($row): array
    {
        $statusLabel = match ($row->status) {
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'on_the_way' => 'Dalam Perjalanan',
            'taken' => 'Diambil Driver',
            'open' => 'Menunggu Driver',
            default => ucfirst(str_replace('_', ' ', $row->status)),
        };

        return [
            $row->order_code,
            $row->customer?->name ?? '-',
            $row->driver?->name ?? '-',
            $row->pickup_address,
            $row->destination_address,
            (float) $row->distance_km,
            (float) $row->total_fare,
            $statusLabel,
            $row->created_at ? Date::dateTimeToExcel($row->created_at) : '-',
            $row->completed_at ? Date::dateTimeToExcel($row->completed_at) : '-',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();

                if ($highestRow >= 2) {
                    // Currency column (G) - treat as number
                    $sheet->getStyle("G2:G{$highestRow}")->getNumberFormat()
                        ->setFormatCode('#,##0');

                    // Distance column (F) - number with 2 decimals
                    $sheet->getStyle("F2:F{$highestRow}")->getNumberFormat()
                        ->setFormatCode('#,##0.00');

                    // Date columns (I and J)
                    $sheet->getStyle("I2:J{$highestRow}")->getNumberFormat()
                        ->setFormatCode('dd mmm yyyy, hh:mm');
                }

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
