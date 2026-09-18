<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasRoles, HasApiTokens, MustVerifyEmailTrait;

    protected $fillable = [
        'name',
        'email',
        'employee_id',
        'department',
        'password',
        'lang',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function intakeRequests()
    {
        return $this->hasMany(IntakeRequest::class);
    }

    public function pmoEnrichments()
    {
        return $this->hasMany(PmoEnrichment::class, 'pmo_user_id');
    }

    public function scores()
    {
        return $this->hasMany(Score::class, 'scored_by');
    }

    public function notifications()
    {
        return $this->hasMany(\App\Models\Notification::class);
    }
}
