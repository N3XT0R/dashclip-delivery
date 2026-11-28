<?php

declare(strict_types=1);

namespace App\Services\Censor;

use App\Enum\Team\TeamSettingEnum;
use App\Models\Team;
use App\Repository\TeamSettingRepository;

final readonly class CensorRequestService
{
    public function __construct(private TeamSettingRepository $settings)
    {
    }

    /** Resolve the upload wish once the team is known; unknown teams remain undecided. */
    public function forTeam(?Team $team): ?bool
    {
        return $team === null ? null : (bool) $this->settings->get($team, TeamSettingEnum::CENSOR_LICENSE_PLATES);
    }
}
