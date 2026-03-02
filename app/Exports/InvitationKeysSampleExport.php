<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InvitationKeysSampleExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return ['name', 'mobile', 'email', 'participation_type', 'count'];
    }

    public function array(): array
    {
        return [
            ['Anjana Menon', '+91 9876543210', 'delegate@example.com', 'delegate', 2],
            ['Rahul Nair', '+91 9123456780', 'speaker@example.com', 'speaker', 1],
        ];
    }
}
