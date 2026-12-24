<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Outcome of the most recent runs of one scheduled task, as shown in the system health view.
 */
class ScheduledTaskRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'task',
        'last_succeeded_at',
        'last_failed_at',
        'last_exit_code',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_succeeded_at' => 'datetime',
            'last_failed_at' => 'datetime',
            'last_exit_code' => 'integer',
        ];
    }
}
