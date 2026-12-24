<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The distribution report sent for one calendar week. Its unique week keeps a repeated run from
 * sending the report again.
 */
class WeeklyReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'week',
        'status',
        'report',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['report' => 'array'];
    }
}
