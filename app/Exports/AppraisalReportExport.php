<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class AppraisalReportExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithCustomValueBinder
{
    public function __construct(private Collection $rows, private bool $performance = false) {}

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->performance ? ['No', 'NPK', 'Employee Name', 'Periode', 'Branch', 'Organization Name', 'Employee Status', 'Skor KPI', 'Rata-rata Kompetensi', 'Nilai Akhir'] : ['Doc No', 'Employee Name', 'Periode', 'Branch', 'Organization Name', 'Employee Status', 'Join Date', 'Approval', 'Status'];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }
        return parent::bindValue($cell, $value);
    }
}
