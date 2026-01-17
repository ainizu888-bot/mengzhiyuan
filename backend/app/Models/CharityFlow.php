<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CharityFlow extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'amount',
        'source',
        'related_id',
        'remark',
    ];
}
