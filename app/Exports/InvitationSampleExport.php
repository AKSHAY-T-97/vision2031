<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InvitationSampleExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            'invitee_name',
            'mobile',
            'email',
            'category_id',
            'participation_type',
            'message',
        ];
    }

    public function array(): array
    {
        return [
            [
                'Asha Kumar',
                '+91 98765 43210',
                'asha@example.com',
                '1',
                'delegate',
                'VIP invite for the summit.',
            ],
        ];
    }
}
