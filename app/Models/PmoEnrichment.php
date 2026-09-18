<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PmoEnrichment extends Model
{
    use HasFactory;

    protected $fillable = [
        'intake_request_id',
        'pmo_user_id',
        'feature_requirements',
        'objectives_goals',
        'resource_forecast',
        'concept_note',
    ];

    public function intakeRequest()
    {
        return $this->belongsTo(IntakeRequest::class);
    }

    public function pmoUser()
    {
        return $this->belongsTo(User::class, 'pmo_user_id');
    }
}
