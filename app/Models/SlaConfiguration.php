<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SlaConfiguration extends Model
{
    use HasFactory;

    protected $fillable = [
        'status_from',
        'status_to',
        'max_hours',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'max_hours' => 'integer',
    ];

    public function getMaxDaysAttribute()
    {
        return round($this->max_hours / 24, 1);
    }

    public static function getSlaForTransition($from, $to)
    {
        return self::where('status_from', $from)
            ->where('status_to', $to)
            ->where('is_active', true)
            ->first();
    }
}