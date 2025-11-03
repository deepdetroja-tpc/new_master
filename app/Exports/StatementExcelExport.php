<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class StatementExcelExport implements FromCollection, WithHeadings, WithStyles
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        // Return the filtered and formatted data to be exported
        return collect($this->data);
    }

    public function headings(): array
    {
        return [
            'Srn',
            'Date',
            'User',
            'Description',
            'Debit',
            'Credit',
            'Closing Balance',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $rowNumber = 2;
        foreach ($this->data as $row) {
            if (isset($row['status_flag']) && $row['status_flag'] === 'pending') {
                $sheet->getStyle("A{$rowNumber}:G{$rowNumber}")->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => [
                            'rgb' => 'FFBF00',
                        ],
                    ],
                ]);
            }
            $rowNumber++;
        }
        return [];
    }
}
