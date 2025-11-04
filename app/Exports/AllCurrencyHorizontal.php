<?php
namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AllCurrencyHorizontal implements FromView, WithStyles
{
    protected $data;
    protected $types;

    public function __construct(array $data, array $types)
    {
        $this->data = $data;
        $this->types = $types;
    }

    public function view(): View
    {
        return view('Admin.Master.AllCurHorizontalExcel', [
            'data' => $this->data,
            'types' => $this->types,
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        $startRow = 3;
        $lastColIndex = 4 + (count($this->types) * 3);
        $lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex);

        $rowNumber = $startRow;
        foreach ($this->data as $row) {
            if (isset($row['status_flag']) && $row['status_flag'] === 'pending') {
                $sheet->getStyle("A{$rowNumber}:{$lastColLetter}{$rowNumber}")->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFBF00'],
                    ],
                ]);
            }
            $rowNumber++;
        }

        return [];
    }
}
