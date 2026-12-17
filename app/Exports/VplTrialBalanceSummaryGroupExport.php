<?php

namespace App\Exports;

use App\Exports\Concerns\PrettifiesSheet;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\FromView;

class VplTrialBalanceSummaryGroupExport implements FromView, WithEvents
{
    use PrettifiesSheet;

    public function __construct(
        private array $groups,
        private array $purposeCols,
        private string $cpnyid,
        private Carbon $from,
        private Carbon $to
    ) {
    }

    public function view(): View
    {
        return view('pages.report-vpl.partials.summary-group-table', [
            'groups'      => $this->groups,
            'purposeCols' => $this->purposeCols,
            'cpnyid'      => $this->cpnyid,
            'from'        => $this->from,
            'to'       => $this->to,
            'forExport'   => true,
        ]);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $this->prettifySheet($event->sheet->getDelegate(), 1, '7C3AED');
            },
        ];
    }
}
