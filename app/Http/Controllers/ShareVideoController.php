<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enum\PanelEnum;
use App\Filament\Standard\Resources\VideoResource;
use App\Models\User;
use App\Repository\TeamRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Entry point of the share menu: leads to the upload form, where the browser hands over the video.
 * The video itself is never sent here.
 */
final class ShareVideoController extends Controller
{
    public function __invoke(Request $request, TeamRepository $teams): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return redirect()->to(VideoResource::getUrl(
            'create',
            ['shared' => 1],
            panel: PanelEnum::STANDARD->value,
            tenant: $teams->getWorkingTeamForUser($user),
        ));
    }
}
