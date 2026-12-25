<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\Auth;

use App\Models\Team;
use App\Repository\TeamRepository;
use App\Repository\VideoRepository;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Tenancy\RegisterTenant;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Creates a further team, for example for a family that collects footage together. The creator
 * owns it, invites the others, and from then on works in it: the personal team stays as fallback.
 */
class RegisterTeam extends RegisterTenant
{
    public static function getLabel(): string
    {
        return __('teams.register.label');
    }

    /** Every signed-in submitter may found a team. */
    public static function canView(): bool
    {
        return auth()->check();
    }

    public function form(Schema $schema): Schema
    {
        $personalVideoCount = $this->personalVideoCount();

        return $schema->components([
            TextInput::make('name')
                ->label(__('teams.fields.name'))
                ->required()
                ->maxLength(255),
            TextInput::make('display_name')
                ->label(__('teams.fields.display_name'))
                ->helperText(__('teams.fields.display_name_helper'))
                ->maxLength(255),
            Toggle::make('take_over_videos')
                ->label(trans_choice('teams.fields.take_over_videos', $personalVideoCount, ['count' => $personalVideoCount]))
                ->helperText(__('teams.fields.take_over_videos_helper'))
                ->visible($personalVideoCount > 0),
        ]);
    }

    /**
     * @param array{name: string, display_name?: string|null, take_over_videos?: bool} $data
     */
    protected function handleRegistration(array $data): Model
    {
        $user = auth()->user();
        $teams = app(TeamRepository::class);

        return DB::transaction(function () use ($user, $teams, $data): Team {
            $team = $teams->createTeamForOwner($user, $data['name']);
            $team->forceFill(['display_name' => $data['display_name'] ?? null])->save();
            $personal = $teams->getDefaultTeamForUser($user);

            if ($personal !== null) {
                $teams->copyChannelSelection($personal, $team);

                if ($data['take_over_videos'] ?? false) {
                    $moved = app(VideoRepository::class)->moveToTeam($personal, $team);
                    activity('teams')->causedBy($user)->performedOn($team)
                        ->withProperties(['moved_videos' => $moved])
                        ->log('Videos taken over from the personal team');
                }
            }

            $teams->rememberCurrentTeam($user, $team);

            return $team;
        });
    }

    private function personalVideoCount(): int
    {
        $personal = app(TeamRepository::class)->getDefaultTeamForUser(auth()->user());

        return $personal === null ? 0 : app(VideoRepository::class)->countForTeam($personal);
    }
}
