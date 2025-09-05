<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ChatMessagesExport implements FromCollection, WithHeadings, WithMapping
{
    protected $messages;

    public function __construct(Collection $messages)
    {
        $this->messages = $messages;
    }

    public function collection(): Collection
    {
        return $this->messages;
    }

    public function headings(): array
    {
        return [
            'Full Name',
            'Message',
            'Receiver Message',
            'Group Name',
            'Created At',
        ];
    }

    public function map($row): array
    {
        return [
            $row->full_name,
            $row->message,
            $row->receiver_message,
            $row->group_name ,
            $row->created_at,
        ];
    }
}
