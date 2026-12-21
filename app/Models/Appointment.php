<?php

namespace App\Models;

use App\Enums\AppointmentPurpose;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'contact_consent' => 'boolean'
        ];
    }
}
