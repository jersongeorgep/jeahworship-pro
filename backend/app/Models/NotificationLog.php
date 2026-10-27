<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'custom_notification_id',
        'user_id',
        'channel',
        'status',
        'response',
    ];

    public function customNotification()
    {
        return $this->belongsTo(CustomNotification::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
