<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Score extends Model
{
    use HasFactory;

    protected $fillable = [
        'intake_request_id',
        'scored_by',
        'strategic_alignment',
        'resource_availability',
        'duration',
        'complexity',
        'stakeholder_support',
        'final_score',
    ];

    protected $casts = [
        'final_score' => 'decimal:2',
    ];

    public function intakeRequest()
    {
        return $this->belongsTo(IntakeRequest::class);
    }

    public function scorer()
    {
        return $this->belongsTo(User::class, 'scored_by');
    }

    public static function calculateFinalScore($strategicAlignment, $resourceAvailability, $duration, $complexity, $stakeholderSupport)
    {
        return ($strategicAlignment + $resourceAvailability + $duration + $complexity + $stakeholderSupport) / 5;
    }
}
