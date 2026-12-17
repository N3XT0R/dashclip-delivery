<?php

declare(strict_types=1);

namespace App\Services\Censor;

use App\Enum\Team\TeamSettingEnum;
use App\Models\Team;
use App\Models\Video;
use App\Repository\VideoRepository;
use Illuminate\Support\Facades\DB;
use App\Repository\TeamSettingRepository;

final readonly class CensorRequestService
{
    public function __construct(private TeamSettingRepository $settings, private VideoRepository $videos)
    {
    }

    /** Resolve the upload wish once the team is known; unknown teams remain undecided. */
    public function forTeam(?Team $team): ?bool
    {
        return $team === null ? null : (bool) $this->settings->get($team, TeamSettingEnum::CENSOR_LICENSE_PLATES);
    }
    /** Preserve the first persisted wish even when a worker holds an older video instance. */
    public function forVideo(Video $video): ?bool
    {
        return DB::transaction(function () use ($video): ?bool {
            $current = Video::query()->whereKey($video->getKey())->lockForUpdate()->firstOrFail();
            $wanted = $current->censor_requested ?? $this->forTeam($current->team()->first());
            if ($current->censor_requested === null && $wanted !== null) {
                $this->videos->update($current, ['censor_requested' => $wanted]);
            }
            $video->setAttribute('censor_requested', $wanted);

            return $wanted;
        });
    }
}
