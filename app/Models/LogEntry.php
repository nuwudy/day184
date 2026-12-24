<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogEntry extends Model
{
    use HasFactory;

    protected $table = 'logs';

    protected $fillable = [
        'user_id',
        'tag_id',
        'type',
        'duration_minutes',
        'is_manual_duration',
        'amount',
        'money_direction',
        'note',
        'logged_at',
        'started_at',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'is_manual_duration' => 'boolean',
            'amount' => 'decimal:2',
            'logged_at' => 'datetime',
            'started_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class);
    }
}
