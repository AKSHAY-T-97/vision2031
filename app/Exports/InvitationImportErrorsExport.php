<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InvitationImportErrorsExport implements FromArray, WithHeadings
{
    /**
     * @var array<int, array<string, string|int|null>>
     */
    protected array $rows;

    /**
     * @param array<int, array<string, string|int|null>> $rows
     */
    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function headings(): array
    {
        return [
            'row',
            'invitee_name',
            'mobile',
            'email',
            'category_id',
            'participation_type',
            'message',
            'error',
        ];
    }

    public function array(): array
    {
        return array_map(function (array $row): array {
            return [
                $row['row'] ?? '',
                $row['invitee_name'] ?? '',
                $row['mobile'] ?? '',
                $row['email'] ?? '',
                $row['category_id'] ?? '',
                $row['participation_type'] ?? '',
                $row['message'] ?? '',
                $row['error'] ?? '',
            ];
        }, $this->rows);
    }
}
