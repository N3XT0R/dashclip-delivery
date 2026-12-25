<?php

declare(strict_types=1);

namespace App\Filament\Standard\Resources;

use App\Enum\Webhook\WebhookDeliveryStatusEnum;
use App\Enum\Webhook\WebhookEventEnum;
use App\Filament\Standard\Resources\WebhookResource\Pages\ListWebhooks;
use App\Models\Webhook;
use App\Services\Webhook\WebhookTestService;
use App\Services\Webhook\WebhookUrlGuard;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Endpoints of the current team that receive signed notifications about the team's videos.
 */
class WebhookResource extends Resource
{
    protected static ?string $model = Webhook::class;

    protected static ?string $tenantRelationshipName = 'webhooks';

    protected static ?string $tenantOwnershipRelationshipName = 'team';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    /** Shortest own secret accepted; generated secrets are longer. */
    public const int MIN_SECRET_LENGTH = 32;

    public static function getNavigationLabel(): string
    {
        return __('webhooks.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('webhooks.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('webhooks.plural_model_label');
    }

    public static function getNavigationGroup(): string
    {
        return __('nav.settings');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('manageWebhooks', Filament::getTenant()) ?? false;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('manageWebhooks', $record->team) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    /** A new random secret for signing; shown to the owner, stored encrypted. */
    public static function newSecret(): string
    {
        return 'whsec_'.Str::random(40);
    }

    /**
     * Optional own signing secret, for receiving systems that expect a secret they chose. Empty
     * means a random one.
     * @return TextInput
     */
    public static function secretField(): TextInput
    {
        return TextInput::make('custom_secret')
            ->label(__('webhooks.fields.custom_secret'))
            ->helperText(__('webhooks.fields.custom_secret_helper'))
            ->password()
            ->revealable()
            ->minLength(self::MIN_SECRET_LENGTH)
            ->maxLength(255)
            ->regex('/^\S+$/')
            ->validationMessages(['regex' => __('webhooks.validation.custom_secret')])
            ->columnSpanFull();
    }

    /**
     * The secret to store: the own one when given, otherwise a new random one.
     * @param array<string, mixed> $data form data, `custom_secret` is removed
     * @return array<string, mixed>
     */
    public static function withSecret(array $data): array
    {
        $customSecret = $data['custom_secret'] ?? null;
        unset($data['custom_secret']);

        return [...$data, 'secret' => filled($customSecret) ? $customSecret : static::newSecret()];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('url')
                    ->label(__('webhooks.fields.url'))
                    ->helperText(__('webhooks.fields.url_helper'))
                    ->required()
                    ->maxLength(2048)
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if (!app(WebhookUrlGuard::class)->hasAllowedShape((string) $value)) {
                            $fail(__('webhooks.validation.url'));
                        }
                    })
                    ->columnSpanFull(),
                CheckboxList::make('events')
                    ->label(__('webhooks.fields.events'))
                    ->options(WebhookEventEnum::subscribableOptions())
                    ->required()
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label(__('webhooks.fields.is_active'))
                    ->default(true),
                // changing the secret later goes through "new secret", so the old one is never shown in the form
                static::secretField()->visibleOn('create'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('latestDelivery'))
            ->columns([
                TextColumn::make('url')
                    ->label(__('webhooks.fields.url'))
                    ->limit(60),
                TextColumn::make('events')
                    ->label(__('webhooks.fields.events'))
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => WebhookEventEnum::tryFrom($state)?->label() ?? $state),
                IconColumn::make('is_active')
                    ->label(__('webhooks.fields.is_active'))
                    ->boolean(),
                TextColumn::make('latestDelivery.status')
                    ->label(__('webhooks.fields.last_delivery'))
                    ->badge()
                    ->formatStateUsing(static fn (WebhookDeliveryStatusEnum $state): string => $state->label())
                    ->color(static fn (WebhookDeliveryStatusEnum $state): string => $state->color())
                    ->placeholder(__('webhooks.no_deliveries')),
            ])
            ->recordActions([
                static::deliveriesAction(),
                static::secretAction(),
                static::sendTestAction(),
                static::rotateSecretAction(),
                EditAction::make()->modal(),
                DeleteAction::make()->modal(),
            ])
            ->emptyStateDescription(__('webhooks.empty_state'));
    }

    public static function deliveriesAction(): Action
    {
        return Action::make('deliveries')
            ->label(__('webhooks.actions.deliveries'))
            ->icon(Heroicon::OutlinedQueueList)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('webhooks.actions.close'))
            ->modalContent(static fn (Webhook $record) => view('filament.standard.webhooks.deliveries', [
                'deliveries' => $record->deliveries()->latest('id')->limit(20)->get(),
            ]));
    }

    public static function secretAction(): Action
    {
        return Action::make('secret')
            ->label(__('webhooks.actions.secret'))
            ->icon(Heroicon::OutlinedKey)
            ->authorize(static fn (Webhook $record): bool => static::canEdit($record))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('webhooks.actions.close'))
            ->modalContent(static fn (Webhook $record) => view('filament.standard.webhooks.secret', [
                'secret' => $record->secret,
            ]));
    }

    /**
     * Sends a simulated event right away and reports the outcome, for connecting a receiving system.
     * @return Action
     */
    public static function sendTestAction(): Action
    {
        return Action::make('send_test')
            ->label(__('webhooks.actions.send_test'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->authorize(static fn (Webhook $record): bool => static::canEdit($record))
            ->modalHeading(__('webhooks.test.heading'))
            ->modalDescription(__('webhooks.test.description'))
            ->modalSubmitActionLabel(__('webhooks.test.submit'))
            ->schema([
                Select::make('event')
                    ->label(__('webhooks.test.event'))
                    ->options(WebhookEventEnum::testOptions())
                    ->default(WebhookEventEnum::TEST->value)
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live(),
                View::make('filament.standard.webhooks.test-payload')
                    ->viewData(static fn (Get $get): array => [
                        'payload' => app(WebhookTestService::class)->samplePayload(
                            WebhookEventEnum::tryFrom((string) $get('event')) ?? WebhookEventEnum::TEST
                        ),
                    ]),
            ])
            ->action(static function (Webhook $record, array $data): void {
                $delivery = app(WebhookTestService::class)->send($record, WebhookEventEnum::from($data['event']));

                if ($delivery->status === WebhookDeliveryStatusEnum::SUCCEEDED) {
                    Notification::make()
                        ->title(__('webhooks.test.succeeded', ['status' => $delivery->response_status]))
                        ->success()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title(__('webhooks.test.failed'))
                    ->body($delivery->last_error)
                    ->danger()
                    ->persistent()
                    ->send();
            });
    }

    public static function rotateSecretAction(): Action
    {
        return Action::make('rotate_secret')
            ->label(__('webhooks.actions.rotate_secret'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->modalDescription(__('webhooks.actions.rotate_secret_description'))
            ->modalSubmitActionLabel(__('webhooks.actions.rotate_secret'))
            ->schema([static::secretField()])
            ->authorize(static fn (Webhook $record): bool => static::canEdit($record))
            ->action(static function (Webhook $record, array $data): void {
                $record->forceFill(['secret' => static::withSecret($data)['secret']])->save();
                Notification::make()->title(__('webhooks.notifications.secret_rotated'))->success()->send();
            });
    }

    /** Only the current team's endpoints, also where tenancy scoping has not been booted. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('team_id', Filament::getTenant()?->getKey());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWebhooks::route('/'),
        ];
    }
}
