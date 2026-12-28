<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Announcements;

use App\Enum\Announcement\AudienceEnum;
use App\Enum\Announcement\LevelEnum;
use App\Models\Announcement;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('filament.admin.navigation.content');
    }

    public static function getModelLabel(): string
    {
        return __('announcements.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('announcements.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            self::text('de'),
            self::text('en'),
            self::link('de'),
            self::link('en'),
            Select::make('level')
                ->label(__('announcements.fields.level'))
                ->options(LevelEnum::class)
                ->default(LevelEnum::INFO)
                ->required(),
            Select::make('audience')
                ->label(__('announcements.fields.audience'))
                ->options(AudienceEnum::class)
                ->default(AudienceEnum::ALL)
                ->required(),
            DateTimePicker::make('starts_at')
                ->label(__('announcements.fields.starts_at'))
                ->seconds(false)
                ->default(now())
                ->required(),
            DateTimePicker::make('ends_at')
                ->label(__('announcements.fields.ends_at'))
                ->helperText(__('announcements.hints.ends_at'))
                ->seconds(false)
                ->after('starts_at')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('text_' . (app()->getLocale() === 'de' ? 'de' : 'en'))
                    ->label(__('announcements.fields.text'))
                    ->limit(80)
                    ->searchable(),
                TextColumn::make('level')->label(__('announcements.fields.level'))->badge(),
                TextColumn::make('audience')->label(__('announcements.fields.audience')),
                TextColumn::make('starts_at')
                    ->label(__('announcements.fields.starts_at'))
                    ->dateTime('d.m.Y, H:i')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label(__('announcements.fields.ends_at'))
                    ->dateTime('d.m.Y, H:i')
                    ->sortable(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }

    private static function text(string $locale): Textarea
    {
        return Textarea::make('text_' . $locale)
            ->label(__('announcements.fields.text_' . $locale))
            ->rows(3)
            ->maxLength(500)
            ->required();
    }

    private static function link(string $locale): TextInput
    {
        return TextInput::make('link_url_' . $locale)
            ->label(__('announcements.fields.link_url_' . $locale))
            ->helperText(__('announcements.hints.link'))
            ->rule('url:https')
            ->maxLength(2048);
    }
}
