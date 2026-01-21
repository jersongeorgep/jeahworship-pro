<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserProfile extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id', 'isTPM', 'center', 'local',
        'church_name', 'place', 'minister',
        'profile_image', 'dob', 'gender', 'job',
        'present_address', 'current_address',
        'saved_date', 'baptized_date', 'holyspirit_date',
        'profile_completed'
    ];
}
