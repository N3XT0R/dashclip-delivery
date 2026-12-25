<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\Auth;

use App\Exceptions\Team\TeamException;
use App\Models\Team;
use App\Services\Team\TeamMembershipService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Tenancy\EditTenantProfile as BaseProfile;
use Filament\Schemas\Schema;

/**
 * Team settings for its owner: names, the shared submitter name and deleting an empty team.
 */
class EditTenantProfile extends BaseProfile
{
    public static function getLabel(): string
    {
        return __('filament.standard.profile.label');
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
            Toggle::make('use_shared_name')
                ->label(__('teams.fields.use_shared_name'))
                ->helperText(__('teams.fields.use_shared_name_helper')),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('delete_team')
                ->label(__('teams.actions.delete'))
                ->color('danger')
                ->requiresConfirmation()
                // the team created with the account stays, only further teams can be deleted
                ->visible(fn (): bool => !$this->tenant->is_personal)
                ->modalDescription(__('teams.actions.delete_description'))
                ->action(function (): void {
                    /** @var Team $team */
                    $team = $this->tenant;

                    try {
                        app(TeamMembershipService::class)->delete($team, auth()->user());
                    } catch (TeamException $exception) {
                        Notification::make()->title(__($exception->translationKey))->danger()->send();

                        return;
                    }

                    Notification::make()->title(__('teams.notifications.deleted'))->success()->send();
                    $this->redirect(Filament::getUrl());
                }),
        ];
    }
}
