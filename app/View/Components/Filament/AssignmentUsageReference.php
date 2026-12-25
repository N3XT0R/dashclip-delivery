<?php

declare(strict_types=1);

namespace App\View\Components\Filament;

use App\Models\Assignment;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class AssignmentUsageReference extends Component
{
    public function __construct(private readonly Assignment $assignment)
    {
    }

    /** Pass the independent optional usage fields explicitly to the presentation template. */
    public function render(): View
    {
        return view('components.filament.assignment-usage-reference', [
            'reference' => $this->assignment->usage_reference,
            'videoUrl' => $this->assignment->usage_video_url,
        ]);
    }
}
