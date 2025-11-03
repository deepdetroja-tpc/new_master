<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class CurrencySheetExport implements FromArray, WithHeadings, WithTitle, WithStyles
{
    protected $currency;
    protected $data;

    public function __construct($currency, $data)
    {
        $this->currency = $currency;
        $this->data = $data;
    }

    public function array(): array
    {
        return $this->data;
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

    public function title(): string
    {
        return strtoupper($this->currency);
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
