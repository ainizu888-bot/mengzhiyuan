<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Commission extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_user_id',
        'deposit_id',
        'scheme_version',
        'target_user_id',
        'level',
        'amount',
        'status',
    ];

    public function sourceUser()
    {
        return $this->belongsTo(User::class, 'source_user_id');
    }

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
