<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One section of the help site, copied for the search in the portal.
 */
class HelpSection extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'locale',
        'url',
        'page_title',
        'heading',
        'content',
    ];
}
