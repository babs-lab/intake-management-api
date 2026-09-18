<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'name',
        'name_en',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public static function isHoliday($date)
    {
        return self::where('date', $date)->exists();
    }

    public static function getHolidaysInRange($startDate, $endDate)
    {
        return self::whereBetween('date', [$startDate, $endDate])->get();
    }

    public static function countBusinessDays($startDate, $endDate)
    {
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        $days = 0;
        $current = $start->copy();
        
        while ($current->lte($end)) {
            if ($current->isWeekday() && !self::isHoliday($current)) {
                $days++;
            }
            $current->addDay();
        }
        
        return $days;
    }

    public static function calculateBusinessHours($startDate, $endDate)
    {
        return self::countBusinessDays($startDate, $endDate) * 8;
    }
}