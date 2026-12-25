<?php

namespace App\Models;

use Database\Factories\BlockedDateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlockedDate extends Model
{
    /** @use HasFactory<BlockedDateFactory> */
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
