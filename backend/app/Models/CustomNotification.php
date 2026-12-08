<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'type',
        'content_type',
        'message',
        'image_path',
        'template_type',
        'template_id',
        'subject',
        'email_body',
        'push_body',
        'sms_body',
        'recipients',
        'target_audience',
        'target_filters',
        'send_email',
        'send_push',
        'send_sms',
        'status',
        'scheduled_at',
        'sent_at',
        'created_by',
    ];

    protected $casts = [
        'recipients' => 'array',
        'target_filters' => 'array',
        'send_email' => 'boolean',
        'send_push' => 'boolean',
        'send_sms' => 'boolean',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function template()
    {
        return $this->belongsTo(NotificationTemplate::class, 'template_id');
    }

    public function logs()
    {
        return $this->hasMany(NotificationLog::class);
    }

    public function comments()
    {
        return $this->hasMany(NotificationComment::class);
    }

    public function isDeath(): bool
    {
        return $this->type === 'death';
    }

    public function usesDeathTemplate(): bool
    {
        return $this->template_type === 'death_template';
    }
}
