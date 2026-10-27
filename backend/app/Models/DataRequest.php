<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataRequest extends Model
{
    use HasFactory;

    public const TYPE_ACCESS = 'access';

    public const TYPE_CORRECTION = 'correction';

    public const TYPE_ERASURE = 'erasure';

    public const TYPE_GRIEVANCE = 'grievance';

    public const TYPE_CONSENT_WITHDRAWAL = 'consent_withdrawal';

    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'details',
        'payload',
        'response',
        'handled_by',
        'requested_at',
        'resolved_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'requested_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
