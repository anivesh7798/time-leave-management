<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'project_id', 'work_date', 'minutes_spent', 'task_description',
    ];

    protected $casts = [
        'work_date' => 'date',
        'minutes_spent' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeForUserOnDate($query, int $userId, string $date)
    {
        return $query->where('user_id', $userId)->whereDate('work_date', $date);
    }
}
