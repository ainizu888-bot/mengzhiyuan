<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_user_id',
        'name',
        'description',
        'plan_file',
        'status',
        'approved_amount',
        'pre_invested_amount',
        'progress_percent',
        'milestones_json',
        'public_visible',
    ];

    protected $casts = [
        'milestones_json' => 'array',
        'public_visible' => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }
}
