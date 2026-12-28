<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages;

use App\Application\Channel\GetCurrentChannel;
use App\Enum\ProcessingStatusEnum;
use App\Enum\StatusEnum;
use App\Filament\Standard\Pages\MyOffers\Table\AssignmentTable;
use App\Filament\Standard\Pages\MyOffers\Tabs\AssignmentTabs;
use App\Filament\Standard\Widgets\ChannelWidgets\AvailableOffersStatsWidget;
use App\Filament\Standard\Widgets\ChannelWidgets\DownloadedOffersStatsWidget;
use App\Filament\Standard\Widgets\ChannelWidgets\ExpiredOffersStatsWidget;
use App\Models\Assignment;
use App\Repository\AssignmentRepository;
use BackedEnum;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ViewField;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Concerns\HasTabs;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use UnitEnum;

class MyOffers extends AbstractChannelOwnerPage implements HasTable
{
    use InteractsWithTable;
    use InteractsWithActions;
    use HasTabs;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'nav.channel_owner';

    protected static ?int $navigationSort = 10;

    public ?string $note = null;

    #[Locked]
    public ?int $reviewIndex = null;


    public static function getNavigationLabel(): string
    {
        return __('my_offers.navigation_label');
    }

    public static function getNavigationBadge(): ?string
    {
        $channel = app(GetCurrentChannel::class)->handle();

        return (string) app(AssignmentRepository::class)->getAvailableOffersCountForChannel($channel);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __(static::$navigationGroup);
    }

    public function getSubheading(): string|Htmlable|null
    {
        return trans('common.channel') . ': ' . $this->getCurrentChannel()?->name;
    }

    public function getTitle(): string
    {
        return __('my_offers.title');
    }

    public function mount(): void
    {
        $this->loadDefaultActiveTab();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getTabsContentComponent(),
            EmbeddedTable::make(),
        ]);
    }

    protected function getHeaderWidgets(): array
    {
        return [
            AvailableOffersStatsWidget::class,
            DownloadedOffersStatsWidget::class,
            ExpiredOffersStatsWidget::class,
        ];
    }

    /**
     * @throws \Exception
     */
    public function getWidgetData(): array
    {
        return [
            'channelId' => $this->getCurrentChannel()?->getKey(),
        ];
    }

    /**
     * @throws BindingResolutionException
     */
    public function getTabs(): array
    {
        $channel = $this->getCurrentChannel();
        return app(AssignmentTabs::class)->make($channel);
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'available';
    }

    public function table(Table $table): Table
    {
        $channel = $this->getCurrentChannelOnlyIfHaveAccess();
        $table = app(AssignmentTable::class)->make($table, $this, $channel);
        $table->modifyQueryUsing(fn (Builder $query): Builder => $this->modifyQueryWithActiveTab($query));

        return $table->header(fn (): ?View => $this->activeTab === 'available'
            ? view('filament.standard.components.offer-review', [
                'offers' => $this->getTableRecords(),
                'index' => $this->reviewIndex,
            ])
            : null);
    }

    /**
     * Move to a one-based position in the channel's filtered and sorted offers, or close the reviewer.
     */
    #[Exposed]
    public function reviewOffer(?int $position): void
    {
        if ($position === null || $this->activeTab !== 'available') {
            $this->reviewIndex = null;
            return;
        }

        /** @var LengthAwarePaginator<int, Assignment> $offers */
        $offers = $this->getTableRecords();
        $offset = max(0, min($position, $offers->total()) - 1);
        $page = intdiv($offset, $offers->perPage()) + 1;
        if ($page !== $offers->currentPage()) {
            $this->setPage($page);
            $this->flushCachedTableRecords();
        }

        $this->reviewIndex = $offset % $offers->perPage();
    }

    public function getDetailsInfolist(Assignment $assignment): Schema
    {
        $video = $assignment->videoWithTrashed;
        $clips = $video?->clipsWithTrashed()->orderBy('start_sec')->get() ?? collect();
        // the preview is worth showing as long as the file is there, being marked as deleted is not enough
        $filesRemoved = $video === null
            || $video->processing_status === ProcessingStatusEnum::Deleted;

        return Schema::make()
            ->livewire($this)
            ->record($assignment)
            ->state([
                'video' => $video,
                'clips' => $clips,
                'note' => $assignment->note,
            ])
            ->schema([
                Section::make(__('my_offers.modal.preview.heading'))
                    ->schema([
                        ViewField::make('preview')
                            ->view('filament.standard.components.video-preview')
                            ->viewData([
                                'video' => $video,
                            ]),
                    ])
                    ->collapsible()
                    ->visible(!$filesRemoved),

                Section::make(__('my_offers.modal.metadata.heading'))
                    ->schema([
                        TextEntry::make('video.human_readable_size')
                            ->label(__('my_offers.modal.metadata.file_size'))
                            ->default('—'),
                        TextEntry::make('video.original_name')
                            ->label(__('my_offers.modal.metadata.filename'))
                            ->default('—'),
                        TextEntry::make('categories')
                            ->label(__('event_categories.plural'))
                            ->state($video?->shownCategories()->pluck('name')->all() ?? [])
                            ->badge()
                            ->color('gray')
                            ->placeholder('—'),
                    ])
                    ->columns(3),
                Section::make(__('my_offers.usage.heading'))
                    ->schema([
                        ViewField::make('usage_display')
                            ->view('filament.components.assignment-usage-entry')
                            ->viewData(fn (Assignment $record): array => ['assignment' => $record]),
                    ]),
                Section::make(__('my_offers.modal.note.heading'))
                    ->schema([
                        Textarea::make('note')
                            ->label(__('my_offers.modal.note.label'))
                            ->placeholder(__('my_offers.modal.note.placeholder'))
                            ->helperText(__('my_offers.modal.note.helper_text'))
                            ->disabled(function () use ($assignment): bool {
                                return false === StatusEnum::isEditableStatus($assignment->status);
                            })
                            ->rows(5),
                    ])
                    ->collapsible(),
                Section::make(__('my_offers.modal.clips.heading'))
                    ->schema([
                        ViewField::make('clips')
                            ->view('filament.standard.components.clips-table')
                            ->viewData([
                                'clips' => $clips,
                            ]),
                    ])
                    ->collapsible()
                    ->hidden(fn (): bool => $clips->isEmpty()),
            ]);
    }
}
