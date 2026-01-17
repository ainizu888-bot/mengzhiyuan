<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvestmentPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'title',
        'description',
        'hero_image',
        'blocks_json',
        'published_version_id',
    ];

    protected $casts = [
        'blocks_json' => 'array',
    ];
}

