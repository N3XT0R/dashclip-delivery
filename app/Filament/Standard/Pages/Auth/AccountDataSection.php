<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\Auth;

use App\Exceptions\Account\AccountDeletionNotAllowedException;
use App\Filament\Auth\PasskeyProvider;
use App\Jobs\BuildAccountExportJob;
use App\Models\User;
use App\Services\Account\AccountDeletionService;
use App\Services\Auth\ImpersonationService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

/**
 * "My data" in the profile: export everything stored about the account, or delete the account.
 */
final readonly class AccountDataSection
{
    public function __construct(
        private AccountDeletionService $deletion,
        private ImpersonationService $impersonation,
        private PasskeyProvider $passkeys,
    ) {
    }

    public function make(User $user): Section
    {
        return Section::make(__('account.title'))
            ->description(__('account.description'))
            ->icon(Heroicon::OutlinedCircleStack)
            ->columnSpanFull()
            // looking at an account does not entitle anyone to take its data or delete it
            ->visible(fn (): bool => !$this->impersonation->isActive())
            ->footerActions([$this->exportAction($user), $this->deleteAction($user)]);
    }

    private function exportAction(User $user): Action
    {
        return Action::make('exportAccountData')
            ->label(__('account.export.action'))
            ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription(__('account.export.description'))
            ->rateLimit(3)
            ->action(static function () use ($user): void {
                BuildAccountExportJob::dispatch($user);
                Notification::make()->success()->title(__('account.export.started'))->send();
            });
    }

    private function deleteAction(User $user): Action
    {
        $blocked = fn (): bool => $this->deletion->blockingTeams($user) !== [];

        return Action::make('deleteAccount')
            ->label(__('account.delete.action'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->modalHeading(__('account.delete.heading'))
            ->modalSubmitActionLabel(__('account.delete.confirm'))
            ->modalSubmitAction(static fn (Action $action): Action|false => $blocked() ? false : $action)
            ->schema(fn (): array => $blocked() ? $this->blockedNotice($user) : [
                UnorderedList::make(array_map(
                    static fn (string $line): Text => Text::make($line),
                    __('account.delete.consequences'),
                )),
                ...$this->confirmation($user),
            ])
            ->rateLimit(5)
            ->action(fn (Component $livewire) => $this->delete($user, $livewire));
    }

    /**
     * @return array<Text|UnorderedList>
     */
    private function blockedNotice(User $user): array
    {
        return [
            Text::make(__('account.delete.errors.teams')),
            UnorderedList::make(array_map(
                static fn (string $team): Text => Text::make($team),
                $this->deletion->blockingTeams($user),
            )),
        ];
    }

    /**
     * Password, or a passkey for those who have one.
     *
     * @return list<Radio|TextInput|Group>
     */
    private function confirmation(User $user): array
    {
        $hasPasskey = $this->passkeys->isEnabled($user);
        $usesPasskey = static fn (Get $get): bool => $hasPasskey && $get('method') === 'passkey';

        return [
            Radio::make('method')
                ->label(__('account.delete.method'))
                ->options([
                    'password' => __('account.delete.password'),
                    'passkey' => __('passkeys.title'),
                ])
                ->default('password')
                ->live()
                ->visible($hasPasskey),
            TextInput::make('currentPassword')
                ->label(__('account.delete.password'))
                ->password()
                ->autocomplete('current-password')
                ->required()
                ->currentPassword(guard: Filament::getAuthGuard())
                ->hidden($usesPasskey),
            Group::make($this->passkeys->getChallengeFormComponents($user))->visible($usesPasskey),
        ];
    }

    private function delete(User $user, Component $livewire): void
    {
        try {
            $this->deletion->delete($user);
        } catch (AccountDeletionNotAllowedException $exception) {
            Notification::make()->danger()->title(__($exception->translationKey))->send();

            return;
        }

        $loginUrl = Filament::getLoginUrl();
        // forget the user instead of logging out: that would write a new sign-in token to the account
        Filament::auth()->logoutCurrentDevice();
        session()->invalidate();
        session()->regenerateToken();
        Notification::make()->success()->title(__('account.delete.done'))->send();
        $livewire->redirect((string) $loginUrl);
    }
}
