<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectFund extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'direction',
        'amount',
        'source',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
