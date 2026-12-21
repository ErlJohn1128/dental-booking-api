<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @use HasFactory<\Database\Factories\BlockedDateFactory>
 */
class BlockedDate extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'open_morning',
        'open_afternoon',
    ];

    protected function casts(): array
    {
        return [
            'open_morning' => 'boolean',
            'open_afternoon' => 'boolean',
        ];
    }
}
