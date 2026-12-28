<?php

namespace App\Filament\Standard\Clusters\ChannelWorkspace\Resources;

use App\Filament\Standard\Clusters\ChannelWorkspace\ChannelWorkspace;
use App\Filament\Standard\Clusters\ChannelWorkspace\Resources\ChannelResource\Pages;
use App\Filament\Standard\Clusters\ChannelWorkspace\Resources\ChannelResource\Schemas\InterestProfileSection;
use App\Filament\Standard\Clusters\ChannelWorkspace\Resources\ChannelResource\RelationManagers\UsersRelationManager;
use App\Filament\Traits\HasChannelAuthorizationTrait;
use App\Models\Channel;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Infolists;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class ChannelResource extends Resource
{
    use HasChannelAuthorizationTrait;
    protected static ?string $model = Channel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = ChannelWorkspace::class;

    public static function getRecordTitleAttribute(): ?string
    {
        return __('common.channel');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('name')
                    ->required(),
                Forms\Components\TextInput::make('creator_name')
                    ->label(__('channel-workspace.channel_resource.creator_name')),
                Forms\Components\TextInput::make('email')
                    ->label(__('common.email'))
                    ->email()
                    ->required(),
                Forms\Components\TextInput::make('youtube_name')
                    ->label(__('common.youtube_name')),
                Forms\Components\Toggle::make('is_video_reception_paused')
                    ->label(__('channel-workspace.channel_resource.indefinite_pause'))
                    ->helperText(__('channel-workspace.channel_resource.indefinite_hint'))
                    ->required(),
                Forms\Components\Toggle::make('show_on_homepage')
                    ->label(__('channel-workspace.channel_resource.show_on_homepage'))
                    ->helperText(__('channel-workspace.channel_resource.show_on_homepage_hint')),
                Forms\Components\DateTimePicker::make('reception_pause_starts_at')
                    ->label(__('channel-workspace.channel_resource.pause_start', ['zone' => config('app.timezone')]))
                    ->timezone(config('app.timezone'))
                    ->seconds(false)
                    ->requiredWith('reception_pause_ends_at')
                    ->helperText(__('channel-workspace.channel_resource.schedule_hint')),
                Forms\Components\DateTimePicker::make('reception_pause_ends_at')
                    ->label(__('channel-workspace.channel_resource.pause_end', ['zone' => config('app.timezone')]))
                    ->timezone(config('app.timezone'))
                    ->seconds(false)
                    ->requiredWith('reception_pause_starts_at')
                    ->after('reception_pause_starts_at')
                    ->helperText(__('channel-workspace.channel_resource.cancel_hint')),
                Forms\Components\FileUpload::make('logo_path')
                    ->label(__('channel-workspace.channel_resource.logo'))
                    ->helperText(__('channel-workspace.channel_resource.logo_hint'))
                    ->disk('public')
                    ->directory('channel-logos')
                    ->visibility('public')
                    ->image()
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                    ->maxSize(512)
                    ->imageResizeMode('contain')
                    ->imageResizeTargetWidth('256')
                    ->imageResizeTargetHeight('256')
                    ->deleteUploadedFileUsing(static function (?string $file): void {
                        if ($file !== null) {
                            Storage::disk('public')->delete($file);
                        }
                    }),
                app(InterestProfileSection::class)->make(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Infolists\Components\TextEntry::make('name'),
                Infolists\Components\TextEntry::make('email')
                    ->label(__('common.email')),
                Infolists\Components\TextEntry::make('youtube_name')
                    ->formatStateUsing(fn ($state) => $state ? '@' . $state : '-')
                    ->url(function (Channel $record) {
                        if ($record->youtube_name) {
                            return 'https://www.youtube.com/@' . $record->youtube_name;
                        }

                        return null;
                    }, true)
                    ->placeholder('-'),
                Infolists\Components\IconEntry::make('is_video_reception_paused')
                    ->label(__('common.is_video_reception_paused'))
                    ->state(fn (Channel $record): bool => $record->isReceptionPaused())
                    ->boolean(),
                Infolists\Components\TextEntry::make('reception_pause_starts_at')
                    ->label(__('channel-workspace.channel_resource.pause_start', ['zone' => config('app.timezone')]))
                    ->dateTime('d.m.Y, H:i', config('app.timezone'))
                    ->placeholder('–'),
                Infolists\Components\TextEntry::make('reception_pause_ends_at')
                    ->label(__('channel-workspace.channel_resource.pause_end', ['zone' => config('app.timezone')]))
                    ->dateTime('d.m.Y, H:i', config('app.timezone'))
                    ->placeholder('–'),
                Infolists\Components\IconEntry::make('show_on_homepage')
                    ->label(__('channel-workspace.channel_resource.show_on_homepage'))
                    ->boolean(),
                Infolists\Components\TextEntry::make('preferredCategories.name')
                    ->label(__('channel_interests.preferred'))
                    ->badge()
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('excludedCategories.name')
                    ->label(__('channel_interests.excluded'))
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('min_clip_seconds')
                    ->label(__('channel_interests.min_seconds'))
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('max_clip_seconds')
                    ->label(__('channel_interests.max_seconds'))
                    ->placeholder('-'),
                Infolists\Components\ImageEntry::make('logo_path')
                    ->label(__('channel-workspace.channel_resource.logo'))
                    ->disk('public')
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('created_at')
                    ->label(__('common.created_at'))
                    ->dateTime()
                    ->placeholder('-'),
                Infolists\Components\TextEntry::make('updated_at')
                    ->label(__('common.updated_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute(self::getRecordTitleAttribute())
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('youtube_name')
                    ->label(__('common.youtube_name'))
                    ->formatStateUsing(fn ($state) => $state ? '@' . $state : '-')
                    ->url(function (Channel $record) {
                        if ($record->youtube_name) {
                            return 'https://www.youtube.com/@' . $record->youtube_name;
                        }

                        return null;
                    }, true)
                    ->searchable(),
                Tables\Columns\ImageColumn::make('logo_path')
                    ->label(__('channel-workspace.channel_resource.logo'))
                    ->disk('public'),
                Tables\Columns\IconColumn::make('is_video_reception_paused')
                    ->label(__('common.is_video_reception_paused'))
                    ->state(fn (Channel $record): bool => $record->isReceptionPaused())
                    ->boolean(),
                Tables\Columns\IconColumn::make('show_on_homepage')
                    ->label(__('channel-workspace.channel_resource.show_on_homepage'))
                    ->boolean(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
            ])
            ->toolbarActions([
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getRelations(): array
    {
        return [
            UsersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChannels::route('/'),
            'view' => Pages\ViewChannel::route('/{record}'),
            'edit' => Pages\EditChannel::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        /**
         * @var Builder<Channel> $parent
         */
        $parent = parent::getEloquentQuery();

        return $parent->userHasAccess(auth()->user());
    }
}
