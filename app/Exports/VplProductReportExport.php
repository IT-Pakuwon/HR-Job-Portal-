<?php

namespace App\Exports;

use App\Exports\Concerns\PrettifiesSheet;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\FromView;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class VplProductReportExport implements FromView, WithEvents
{
    use PrettifiesSheet;

    /** Column the blade table renders "Image Product" into. */
    private const PHOTO_COLUMN = 'C';

    /** Excel width units (~7px each) and row height (pt) of the photo cell; the image is sized to fit inside. */
    private const PHOTO_COL_WIDTH = 14;
    private const PHOTO_ROW_HEIGHT = 42;

    public function __construct(
        private array $groups,
        private string $cpnyid,
        private Carbon $from,
        private Carbon $to
    ) {
    }

    public function view(): View
    {
        return view('pages.report-vpl.partials.product-report-table', [
            'groups'    => $this->groups,
            'cpnyid'    => $this->cpnyid,
            'from'      => $this->from,
            'to'     => $this->to,
            'forExport' => true,
        ]);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->prettifySheet($sheet, 1, '0284C7');

                // Fixed width so the photo has a real cell to sit in (autosize would
                // collapse this column — its cells hold no text).
                $sheet->getColumnDimension(self::PHOTO_COLUMN)->setAutoSize(false)->setWidth(self::PHOTO_COL_WIDTH);
                $this->drawPhotos($sheet);
            },
        ];
    }

    /**
     * Places each tenant's photo as a real PhpSpreadsheet drawing instead of relying
     * on the blade's <img> tag — the HTML-to-XLSX reader can't turn a data: URI <img>
     * into something the Xlsx writer can save (see photoBytes() on the controller for
     * why), so the blade renders the "Image Product" cell empty for export and this
     * fills it in afterwards. Row numbers are derived by walking $this->groups in the
     * exact same order/branching the blade template uses to emit <tr> rows, since
     * that's what determines which spreadsheet row each tenant block lands on.
     */
    private function drawPhotos(Worksheet $sheet): void
    {
        $row = 1; // header row

        foreach ($this->groups as $group) {
            if ($group['is_first_of_category']) {
                $row++;
            }

            $rowsCount = max(1, count($group['rows']));

            for ($i = 0; $i < $rowsCount; $i++) {
                $row++;

                if ($i === 0 && $group['is_first_of_tenant'] && $group['photo']) {
                    $this->drawPhoto($sheet, $group['photo'], $group['tenant'], $row);
                }
            }
        }
    }

    private function drawPhoto(Worksheet $sheet, array $photo, string $tenant, int $row): void
    {
        $gd = @imagecreatefromstring($photo['bytes']);

        if ($gd === false) {
            return;
        }

        [$renderingFunction, $mimeType] = match ($photo['extension']) {
            'png'   => [MemoryDrawing::RENDERING_PNG, MemoryDrawing::MIMETYPE_PNG],
            'gif'   => [MemoryDrawing::RENDERING_GIF, MemoryDrawing::MIMETYPE_GIF],
            default => [MemoryDrawing::RENDERING_JPEG, MemoryDrawing::MIMETYPE_JPEG],
        };

        $drawing = new MemoryDrawing();
        $drawing->setName($tenant);
        $drawing->setImageResource($gd);
        $drawing->setRenderingFunction($renderingFunction);
        $drawing->setMimeType($mimeType);
        $drawing->setResizeProportional(true);

        // Fit the image inside the cell (px: col ≈ 7/unit + 5, row = pt * 4/3), 4px margin.
        $maxW = self::PHOTO_COL_WIDTH * 7 + 5 - 8;
        $maxH = (int) (self::PHOTO_ROW_HEIGHT * 4 / 3) - 8;
        $drawing->setHeight($maxH);
        if ($drawing->getWidth() > $maxW) {
            $drawing->setWidth($maxW);
        }

        // Two-cell anchor + editAs=twoCell: the image is tied to the cell, so it moves
        // with it and is hidden when its row is filtered out or sorted away.
        $cell = self::PHOTO_COLUMN.$row;
        $drawing->setCoordinates($cell);
        $drawing->setOffsetX(4);
        $drawing->setOffsetY(4);
        $drawing->setCoordinates2($cell);
        $drawing->setOffsetX2(4 + $drawing->getWidth());
        $drawing->setOffsetY2(4 + $drawing->getHeight());
        $drawing->setEditAs('twoCell');
        $drawing->setWorksheet($sheet);

        $sheet->getRowDimension($row)->setRowHeight(self::PHOTO_ROW_HEIGHT);
    }
}
