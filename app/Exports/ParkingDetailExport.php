<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ParkingDetailExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public const HEADINGS = [
        'Doc ID', 'Date', 'Name', 'Company', 'Site', 'Department', 'Nopol',
        'Jenis Kendaraan', 'Start Date', 'End Date', 'Parking Type', 'Status',
    ];

    public function __construct(private Collection $rows) {}

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function collection()
    {
        return $this->rows;
    }
}
