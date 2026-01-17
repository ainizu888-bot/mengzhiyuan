<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CharityDonation extends Model
{
    use HasFactory;

    protected $fillable = [
        'amount',
        'organization',
        'donate_date',
        'proof_file',
        'description',
    ];

    protected $casts = [
        'donate_date' => 'date',
    ];
}
