<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\Auth;

use App\Repository\TeamRepository;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\RegisterTenant;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

/**
 * Creates a further team, for example for a family that collects footage together. The creator
 * owns it and invites the others.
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
        return $schema->components([
            TextInput::make('name')
                ->label(__('teams.fields.name'))
                ->required()
                ->maxLength(255),
            TextInput::make('display_name')
                ->label(__('teams.fields.display_name'))
                ->helperText(__('teams.fields.display_name_helper'))
                ->maxLength(255),
        ]);
    }

    /**
     * @param array{name: string, display_name?: string|null} $data
     */
    protected function handleRegistration(array $data): Model
    {
        $team = app(TeamRepository::class)->createTeamForOwner(auth()->user(), $data['name']);
        $team->forceFill(['display_name' => $data['display_name'] ?? null])->save();

        return $team;
    }
}
