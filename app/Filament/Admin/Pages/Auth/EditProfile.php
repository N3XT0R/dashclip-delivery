<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages\Auth;

use App\Facades\NotificationDiscovery;
use App\Models\User;
use App\Notifications\AbstractUserNotification;
use App\Repository\UserMailConfigRepository;
use App\Services\LocaleDiscoveryService;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditProfile extends BaseEditProfile
{
    protected static bool $isScopedToTenant = false;

    private const CHECKBOX_NAMESPACE = 'notifications.mail.types.';

    public function getSubheading(): ?string
    {
        return __('profile.description');
    }

    /**
     * Keep the security methods alongside account details in the full panel layout.
     */
    public function content(Schema $schema): Schema
    {
        $components = [$this->getFormContentComponent()->columnSpan(static::isSimple() ? 1 : ['xl' => 2])];
        $multiFactorSection = $this->getMultiFactorAuthenticationContentComponent();

        if ($multiFactorSection !== null) {
            $components[] = $multiFactorSection;
        }

        array_push($components, ...$this->additionalSections());

        return $schema
            ->columns(static::isSimple() ? 1 : ['xl' => 3])
            ->components($components);
    }


    /**
     * Sections below the account details that only one of the panels offers.
     *
     * @return list<Component>
     */
    protected function additionalSections(): array
    {
        return [];
    }

    /**
     * Group account preferences and sensitive changes using the shared panel components.
     */
    public function form(Schema $schema): Schema
    {
        /**
         * @var TextInput $nameComponent
         */
        $nameComponent = $this->getNameFormComponent();
        return $schema
            ->inlineLabel(false)
            ->components([
                Section::make(__('profile.account.title'))
                    ->description(__('profile.account.description'))
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->columns(2)
                    ->schema([
                        $nameComponent->unique(),
                        $this->getSubmittedNameComponent(),
                        $this->getLocaleComponent(),
                    ]),
                Section::make(__('profile.security.title'))
                    ->description(__('profile.security.description'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->columns(2)
                    ->schema([
                        $this->getEmailFormComponent()->columnSpanFull(),
                        $this->getPasswordFormComponent(),
                        $this->getPasswordConfirmationFormComponent(),
                        $this->getCurrentPasswordFormComponent()->columnSpanFull(),
                    ]),
                $this->getNotificationComponent(),
            ]);
    }

    protected function getSubmittedNameComponent(): Component
    {
        return TextInput::make('submitted_name')
            ->required()
            ->label(__('filament.admin.labels.applicant_name'))
            ->unique('users')
            ->maxLength(255);
    }

    protected function getLocaleComponent(): Component
    {
        $discovery = app(LocaleDiscoveryService::class);
        $options = collect($discovery->list())
            ->mapWithKeys(fn (string $locale) => [$locale => $discovery->label($locale)])
            ->toArray();

        return Select::make('locale')
            ->label(__('filament.admin.labels.locale'))
            ->options($options)
            ->native(false)
            ->placeholder(__('filament.admin.labels.locale_system_default'));
    }

    protected function getNotificationComponent(): Component
    {
        /**
         * @var User $user
         */
        $user = $this->getUser();
        $repo = app(UserMailConfigRepository::class);

        return Section::make(__('notifications.preferences.title'))
            ->description(__('notifications.preferences.description'))
            ->icon(Heroicon::OutlinedBell)
            ->collapsed()
            ->schema(
                collect($this->visibleNotifications($user))
                    ->map(fn (string $class): Fieldset => $this->notificationFieldset($class, $user, $repo))
                    ->all()
            );
    }

    /**
     * One switch per delivery channel; a required notice shows them locked and switched on.
     *
     * @param class-string<AbstractUserNotification> $class
     */
    private function notificationFieldset(string $class, User $user, UserMailConfigRepository $repo): Fieldset
    {
        $isRequired = !$class::isConfigurable();

        return Fieldset::make(__(self::CHECKBOX_NAMESPACE . $class))
            ->columns(2)
            ->schema(array_map(
                static fn (string $channel): Checkbox => Checkbox::make("notifications.{$channel}.types.{$class}")
                    ->label(__('notifications.channels.' . $channel))
                    ->helperText($isRequired ? __('notifications.preferences.required') : null)
                    ->disabled($isRequired)
                    ->dehydrated(!$isRequired)
                    ->formatStateUsing(
                        static fn (): bool => $isRequired || $repo->isChannelAllowed($user, $class, $channel)
                    ),
                $class::supportedChannels(),
            ));
    }

    /**
     * Notifications whose preferences are shown to the user, required ones included.
     * @param User $user
     * @return list<class-string<AbstractUserNotification>>
     */
    private function visibleNotifications(User $user): array
    {
        return array_values(array_filter(
            NotificationDiscovery::list(),
            static fn (string $class): bool => $class::isVisibleFor($user),
        ));
    }

    protected function handleRecordUpdate(Model|User $record, array $data): Model
    {
        $repo = app(UserMailConfigRepository::class);

        foreach ($this->visibleNotifications($record) as $class) {
            if (!$class::isConfigurable()) {
                continue;
            }

            foreach ($class::supportedChannels() as $channel) {
                $types = data_get($data, "notifications.{$channel}.types", []);
                if (array_key_exists($class, $types)) {
                    $repo->setChannelForUser($record, $class, $channel, (bool) $types[$class]);
                }
            }
        }

        unset($data['notifications']);

        return parent::handleRecordUpdate($record, $data);
    }
}
