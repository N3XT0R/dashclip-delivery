<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages;

use App\Exceptions\Team\TeamException;
use App\Models\Team;
use App\Models\User;
use App\Repository\TeamInvitationRepository;
use App\Repository\TeamRepository;
use App\Services\Team\TeamMembershipService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Members of the current team: the owner invites and removes people, members can leave. Every
 * member keeps their own sign-in.
 */
class TeamMembers extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'nav.settings';

    public static function getNavigationLabel(): string
    {
        return __('teams.members.navigation_label');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __(static::$navigationGroup);
    }

    public function getTitle(): string
    {
        return __('teams.members.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            // the personal team is never shared: inviting others starts with a team of its own
            EmptyState::make(__('teams.members.personal_heading'))
                ->description(__('teams.members.personal_description'))
                ->icon(Heroicon::OutlinedUserGroup)
                ->footer([
                    Action::make('create_team')
                        ->label(__('teams.register.label'))
                        ->url(fn (): ?string => Filament::getTenantRegistrationUrl()),
                ])
                ->visible(fn (): bool => $this->team()->is_personal),
            EmbeddedTable::make()
                ->visible(fn (): bool => !$this->team()->is_personal),
            Section::make(__('teams.members.invitations_heading'))
                ->visible(fn (): bool => $this->isOwner() && !$this->team()->is_personal)
                ->schema([
                    View::make('filament.standard.teams.invitations')
                        ->viewData(fn (): array => [
                            'invitations' => app(TeamInvitationRepository::class)->openForTeam($this->team()),
                        ]),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            // the pivot table has its own id, so only the user columns are selected
            ->query(fn () => $this->team()->users()->getQuery()->select('users.*'))
            ->columns([
                TextColumn::make('display_name')
                    ->label(__('teams.members.columns.name')),
                TextColumn::make('email')
                    ->label(__('teams.members.columns.email'))
                    ->visible(fn (): bool => $this->isOwner()),
                TextColumn::make('role')
                    ->label(__('teams.members.columns.role'))
                    ->state(fn (User $record): string => $this->team()->owner_id === $record->getKey()
                        ? __('teams.members.roles.owner')
                        : __('teams.members.roles.member'))
                    ->badge(),
            ])
            ->headerActions([
                $this->inviteAction(),
                $this->leaveAction(),
            ])
            ->recordActions([
                $this->transferAction(),
                $this->removeAction(),
            ])
            ->paginated(false);
    }

    public function inviteAction(): Action
    {
        return Action::make('invite')
            ->label(__('teams.actions.invite'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->visible(fn (): bool => $this->isOwner())
            ->schema([
                TextInput::make('email')
                    ->label(__('teams.members.columns.email'))
                    ->email()
                    ->required(),
            ])
            ->action(fn (array $data): bool => $this->run(
                fn (TeamMembershipService $memberships) => $memberships->invite($this->team(), auth()->user(), $data['email']),
                __('teams.notifications.invited', ['email' => $data['email']]),
            ));
    }

    public function leaveAction(): Action
    {
        return Action::make('leave')
            ->label(__('teams.actions.leave'))
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (): bool => !$this->isOwner())
            ->action(function (): void {
                if ($this->run(
                    fn (TeamMembershipService $memberships) => $memberships->leave($this->team(), auth()->user()),
                    __('teams.notifications.left', ['team' => $this->team()->name]),
                )) {
                    $this->redirect(Filament::getUrl(app(TeamRepository::class)->getWorkingTeamForUser(auth()->user())));
                }
            });
    }

    public function transferAction(): Action
    {
        return Action::make('transfer')
            ->label(__('teams.actions.transfer'))
            ->requiresConfirmation()
            ->modalDescription(__('teams.actions.transfer_description'))
            ->visible(fn (User $record): bool => $this->isOwner() && $record->getKey() !== $this->team()->owner_id)
            ->action(fn (User $record): bool => $this->run(
                fn (TeamMembershipService $memberships) => $memberships->transferOwnership(
                    $this->team(),
                    auth()->user(),
                    $record,
                ),
                __('teams.notifications.transferred', ['name' => $record->display_name]),
            ));
    }

    public function removeAction(): Action
    {
        return Action::make('remove')
            ->label(__('teams.actions.remove'))
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (User $record): bool => $this->isOwner() && $record->getKey() !== $this->team()->owner_id)
            ->action(fn (User $record): bool => $this->run(
                fn (TeamMembershipService $memberships) => $memberships->remove($this->team(), auth()->user(), $record),
                __('teams.notifications.removed', ['name' => $record->display_name]),
            ));
    }

    public function revokeInvitation(int $invitationId): void
    {
        if ($this->isOwner()) {
            app(TeamInvitationRepository::class)->revoke($this->team(), $invitationId);
        }
    }

    private function team(): Team
    {
        /** @var Team $team */
        $team = Filament::getTenant();

        return $team;
    }

    private function isOwner(): bool
    {
        return app(TeamRepository::class)->isUserOwnerOfTeam(auth()->user(), $this->team());
    }

    /**
     * Runs a membership change and reports the outcome.
     *
     * @param Closure(TeamMembershipService): mixed $change
     * @param string $successMessage
     * @return bool whether the change was made
     */
    private function run(Closure $change, string $successMessage): bool
    {
        try {
            $change(app(TeamMembershipService::class));
        } catch (TeamException $exception) {
            Notification::make()->title(__($exception->translationKey))->danger()->send();

            return false;
        }

        Notification::make()->title($successMessage)->success()->send();

        return true;
    }
}
