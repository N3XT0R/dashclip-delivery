<?php

declare(strict_types=1);

namespace App\Filament\Standard\Clusters\ChannelWorkspace\Resources\ChannelResource\Schemas;

use App\DTO\Channel\ChannelInterestDto;
use App\Exceptions\Distribution\DistributionAlreadyRunningException;
use App\Models\Channel;
use App\Services\DistributionSimulationService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Form section in which a channel says which clips it prefers and which it does not want.
 */
final readonly class InterestProfileSection
{
    /** A preview calculates a whole distribution twice, so one person can only start a few. */
    private const int PREVIEWS = 5;

    private const int PREVIEW_SECONDS = 600;

    public function __construct(private DistributionSimulationService $simulation)
    {
    }

    public function make(): Section
    {
        return Section::make(__('channel_interests.heading'))
            ->description(__('channel_interests.description'))
            ->columnSpanFull()
            ->columns(2)
            ->schema([
                $this->categories('preferredCategories', __('channel_interests.preferred'))
                    ->helperText(__('channel_interests.preferred_hint')),
                $this->categories('excludedCategories', __('channel_interests.excluded'))
                    ->helperText(__('channel_interests.excluded_hint'))
                    ->rule(static fn (Get $get): Closure => static function (
                        string $attribute,
                        mixed $value,
                        Closure $fail,
                    ) use ($get): void {
                        if (array_intersect((array) $value, (array) $get('preferredCategories')) !== []) {
                            $fail(__('channel_interests.overlap'));
                        }
                    }),
                $this->seconds('min_clip_seconds', __('channel_interests.min_seconds')),
                $this->seconds('max_clip_seconds', __('channel_interests.max_seconds'))
                    ->rule(static fn (Get $get): Closure => static function (
                        string $attribute,
                        mixed $value,
                        Closure $fail,
                    ) use ($get): void {
                        if ((int) $value < (int) $get('min_clip_seconds')) {
                            $fail(__('channel_interests.max_too_small'));
                        }
                    }),
            ])
            ->footerActions([
                Action::make('previewInterests')
                    ->label(__('channel_interests.preview.action'))
                    ->icon(Heroicon::OutlinedBeaker)
                    ->color('gray')
                    ->action(fn (Get $get, Channel $record) => $this->preview($get, $record)),
            ]);
    }

    private function categories(string $relationship, string $label): Select
    {
        return Select::make($relationship)
            ->label($label)
            ->multiple()
            ->preload()
            ->relationship(
                $relationship,
                app()->getLocale() === 'de' ? 'name_de' : 'name_en',
                static fn (Builder $query): Builder => $query->orderBy('sort_order'),
            );
    }

    private function seconds(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->integer()->minValue(1)->maxValue(86400);
    }

    /** Compare the channel's offers of a run with the saved and with the entered profile. */
    private function preview(Get $get, Channel $channel): void
    {
        $limit = 'channel-interest-preview:' . auth()->id();
        if (!RateLimiter::attempt($limit, self::PREVIEWS, static fn (): bool => true, self::PREVIEW_SECONDS)) {
            Notification::make()->warning()->title(__('channel_interests.preview.too_many'))->send();

            return;
        }

        $id = (int) $channel->getKey();
        try {
            $comparison = $this->simulation->compare([], [$id => new ChannelInterestDto(
                array_map(intval(...), (array) $get('preferredCategories')),
                array_map(intval(...), (array) $get('excludedCategories')),
                filled($get('min_clip_seconds')) ? (int) $get('min_clip_seconds') : null,
                filled($get('max_clip_seconds')) ? (int) $get('max_clip_seconds') : null,
            )]);
        } catch (DistributionAlreadyRunningException) {
            Notification::make()->danger()->title(__('distribution.simulation.running'))->send();

            return;
        }

        Notification::make()
            ->info()
            ->persistent()
            ->title(__('channel_interests.preview.title'))
            ->body(__('channel_interests.preview.result', [
                'current' => $comparison->current->offersOf($id),
                'scenario' => $comparison->scenario->offersOf($id),
            ]))
            ->send();
    }
}
