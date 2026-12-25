<?php

declare(strict_types=1);

namespace App\Http\Controllers\Team;

use App\Enum\PanelEnum;
use App\Exceptions\Team\TeamInvitationInvalidException;
use App\Filament\Standard\Pages\Dashboard;
use App\Http\Controllers\Controller;
use App\Services\Team\TeamMembershipService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Accepts a team invitation from the e-mail link once the person is signed in.
 */
final class TeamInvitationController extends Controller
{
    public function __construct(private readonly TeamMembershipService $memberships)
    {
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        try {
            $team = $this->memberships->accept($token, $request->user());
        } catch (TeamInvitationInvalidException $exception) {
            Notification::make()->title(__($exception->translationKey))->danger()->send();

            return redirect()->to(Filament::getPanel(PanelEnum::STANDARD->value)->getUrl());
        }

        Notification::make()->title(__('teams.notifications.joined', ['team' => $team->name]))->success()->send();

        return redirect()->to(Dashboard::getUrl(panel: PanelEnum::STANDARD->value, tenant: $team));
    }
}
