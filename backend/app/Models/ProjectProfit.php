<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectProfit extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'profit_amount',
        'settled_at',
        'distribution_json',
    ];

    protected $casts = [
        'settled_at' => 'datetime',
        'distribution_json' => 'array',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
