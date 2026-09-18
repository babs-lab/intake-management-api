<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StatusHistory extends Model
{
    use HasFactory;

    protected $table = 'status_history';

    protected $fillable = [
        'intake_request_id',
        'user_id',
        'old_status',
        'new_status',
        'comment',
        'rework_target',
    ];

    public function intakeRequest()
    {
        return $this->belongsTo(IntakeRequest::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
