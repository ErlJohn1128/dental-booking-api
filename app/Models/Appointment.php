<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @use HasFactory<\Database\Factories\AppointmentFactory>
 */
class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'start_time',
        'end_time',
        'name',
        'email',
        'number',
        'contact_consent',
        'purpose',
        'concern',
        'status',
        'reference_code'
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'contact_consent' => 'boolean',
        ];
    }
}
