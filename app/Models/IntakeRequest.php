<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IntakeRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'problem_statement',
        'proposed_solution',
        'benefits_value',
        'stakeholders',
        'desired_delivery_date',
        'regulatory_requirement',
        'estimated_budget',
        'status',
        'attachment_path',
        'project_type',
        'strategic_pillar',
    ];

    protected $casts = [
        'desired_delivery_date' => 'date',
        'regulatory_requirement' => 'boolean',
        'estimated_budget' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pmoEnrichment()
    {
        return $this->hasOne(PmoEnrichment::class);
    }

    public function scores()
    {
        return $this->hasMany(Score::class);
    }

    public function statusHistory()
    {
        return $this->hasMany(StatusHistory::class, 'intake_request_id')->orderBy('created_at', 'desc');
    }

    public function getStatusHistoryAttribute()
    {
        return $this->statusHistory;
    }

    public function notifications()
    {
        return $this->hasMany(\App\Models\Notification::class);
    }
}
