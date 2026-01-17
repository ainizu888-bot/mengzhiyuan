<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvestmentPageVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_key',
        'action',
        'editor_user_id',
        'title',
        'description',
        'hero_image',
        'blocks_json',
    ];

    protected $casts = [
        'blocks_json' => 'array',
    ];
}

