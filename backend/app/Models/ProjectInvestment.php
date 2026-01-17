<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectInvestment extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'investor_user_id',
        'source',
        'amount',
        'status',
        'remark',
    ];
}

