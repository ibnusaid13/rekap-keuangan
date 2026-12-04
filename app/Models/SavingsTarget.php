<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavingsTarget extends Model
{
    protected $fillable = [
        'month',
        'target_amount',
        'notes',
    ];

    protected $casts = [
        'target_amount' => 'integer',
    ];
}
