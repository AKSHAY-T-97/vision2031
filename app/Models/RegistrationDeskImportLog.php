<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegistrationDeskImportLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'imported_by',
        'original_file_name',
        'total_rows',
        'created_count',
        'skipped_count',
        'error_report_url',
    ];

    public function importedBy()
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
