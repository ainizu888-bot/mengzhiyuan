<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'available_balance',
        'frozen_balance',
        'total_commission',
        'monthly_income',
        'monthly_expense',
        'last_deposit_at',
    ];

    protected $casts = [
        'last_deposit_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
