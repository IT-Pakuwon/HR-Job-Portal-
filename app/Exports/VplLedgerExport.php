<?php

namespace App\Exports;

use App\Exports\Concerns\PrettifiesSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class VplLedgerExport implements FromCollection, WithHeadings, WithEvents
{
    use PrettifiesSheet;

    public function __construct(private Collection $rows)
    {
    }

    public function headings(): array
    {
        return [
            'Ref No', 'CreateDate', 'CpnyID', 'Type', 'PostDate',
            'Product ID', 'Expired Date', 'Tenant Name', 'Product Name', 'Qty',
            'Reference Refnbr', 'Purpose', 'Warehouse',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    /** Date columns (1-based): CreateDate (with time), PostDate, Expired Date. */
    private const DATE_COLUMNS = [2 => 'd mmm yyyy hh:mm', 5 => 'd mmm yyyy', 7 => 'd mmm yyyy'];

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->prettifySheet($sheet, 1, '2563EB', null);

                // Write real Excel dates (shown as "1 May 2026") instead of text/locale-dependent d/mm/yyyy.
                foreach (self::DATE_COLUMNS as $col => $format) {
                    $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                    $last = $sheet->getHighestRow();
                    for ($row = 2; $row <= $last; $row++) {
                        $cell = $sheet->getCell($letter.$row);
                        $value = $cell->getValue();
                        if (is_string($value) && preg_match('/^\d{1,2} [A-Za-z]{3} \d{4}/', $value)) {
                            $ts = strtotime($value);
                            if ($ts !== false) {
                                $cell->setValueExplicit(
                                    \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($ts),
                                    \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC
                                );
                            }
                        }
                    }
                    $sheet->getStyle("{$letter}2:{$letter}{$last}")
                        ->getNumberFormat()->setFormatCode($format);
                    $sheet->getStyle("{$letter}2:{$letter}{$last}")
                        ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                }
            },
        ];
    }
}
