<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrintTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'page_size',
        'orientation',
        'width_mm',
        'height_mm',
        'margin_top_mm',
        'margin_right_mm',
        'margin_bottom_mm',
        'margin_left_mm',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public const PAGE_SIZES = [
        'a4' => 'A4',
        'a5' => 'A5',
        'letter' => 'Letter',
        'legal' => 'Legal',
        'custom' => 'Custom',
    ];

    public const ORIENTATIONS = [
        'portrait' => 'Portrait',
        'landscape' => 'Landscape',
    ];

    public function paperSize()
    {
        if ($this->page_size === 'custom') {
            return [
                0,
                0,
                $this->mmToPoints($this->width_mm),
                $this->mmToPoints($this->height_mm),
            ];
        }

        return $this->page_size ?? 'a4';
    }

    public function marginTop(): int
    {
        return (int) ($this->margin_top_mm ?? 10);
    }

    public function marginRight(): int
    {
        return (int) ($this->margin_right_mm ?? 10);
    }

    public function marginBottom(): int
    {
        return (int) ($this->margin_bottom_mm ?? 10);
    }

    public function marginLeft(): int
    {
        return (int) ($this->margin_left_mm ?? 10);
    }

    protected function mmToPoints(?float $mm): float
    {
        $value = $mm ?? 0;

        return $value * 2.83465;
    }
}
